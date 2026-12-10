<?php

namespace App\Services;

use App\Models\Carts\Cart;
use App\Models\Orders\Order;
use App\Models\Orders\OrderItem;
use App\Models\Products\Product;
use App\Models\Users\Address;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles checkout: creates Order + OrderItems from Cart, decrements stock,
 * and creates a pending Payment via PaymentGatewayService.
 *
 * Money is handled as integer IDR (no minor units). Totals are recomputed
 * server-side; client-supplied prices, discounts or shipping are not trusted.
 */
class CheckoutService
{
    /** Sandbox shipping: flat fee in IDR. */
    protected const SANDBOX_SHIPPING_COST_IDR = 0;

    public function __construct(protected PaymentGatewayService $gateway) {}

    public function checkout(Cart $cart, int $addressId, array $shippingSnapshot = [], ?string $customerNote = null): Order
    {
        return DB::transaction(function () use ($cart, $addressId, $shippingSnapshot, $customerNote) {
            $cart->load('items.product');

            // Address must belong to the checking-out user.
            $address = Address::where('address_id', $addressId)->firstOrFail();
            if ((int) $address->user_id !== (int) $cart->user_id) {
                throw ValidationException::withMessages([
                    'address_id' => ['Address does not belong to this user.'],
                ]);
            }

            // Resolve + lock products, recompute valid items server-side; blocked items remain in cart.
            $subtotal = 0;
            $lines = [];
            $warnings = [];
            $includedCartItemIds = [];
            $originalCartItemCount = $cart->items->count();

            foreach ($cart->items as $item) {
                $product = Product::where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = (int) $item->quantity;

                if ($product->product_status !== Product::STATUS_ACTIVE) {
                    $warnings[] = "Product is not available: {$product->product_name}.";

                    continue;
                }

                if ($quantity < 1) {
                    $warnings[] = "Invalid quantity for {$product->product_name}.";

                    continue;
                }

                if ((int) $product->stock < $quantity) {
                    $warnings[] = "Insufficient stock for {$product->product_name}.";

                    continue;
                }

                $unitPrice = (int) round((float) $product->price);
                $subtotal += $unitPrice * $quantity;

                $lines[] = ['product' => $product, 'quantity' => $quantity, 'unit_price' => $unitPrice];
                $includedCartItemIds[] = $item->cart_item_id;
            }

            if ($lines === []) {
                throw ValidationException::withMessages(['cart' => $warnings !== [] ? $warnings : ['Cart is empty.']]);
            }

            $shippingCost = self::SANDBOX_SHIPPING_COST_IDR;
            $discount = 0;
            $total = $subtotal + $shippingCost - $discount;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $cart->user_id,
                'address_id' => $address->address_id,
                'order_status' => Order::STATUS_PENDING_PAYMENT,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'recipient_name' => $this->pick($shippingSnapshot, 'recipient_name', $address->recipient_name),
                'recipient_phone' => $this->pick($shippingSnapshot, 'recipient_phone', $address->recipient_phone),
                'shipping_address_line' => $this->pick($shippingSnapshot, 'shipping_address_line', $address->address_line),
                'shipping_district' => $this->pick($shippingSnapshot, 'shipping_district', $address->district),
                'shipping_city' => $this->pick($shippingSnapshot, 'shipping_city', $address->city),
                'shipping_province' => $this->pick($shippingSnapshot, 'shipping_province', $address->province),
                'shipping_postal_code' => $this->pick($shippingSnapshot, 'shipping_postal_code', $address->postal_code),
                'customer_note' => $customerNote,
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];

                $product->decrement('stock', $line['quantity']);

                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $product->product_id,
                    'product_name_snapshot' => $product->product_name,
                    'sku_snapshot' => $product->sku,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                ]);
            }

            // Convert included items only; blocked + invalid items remain in an active cart.
            if (count($includedCartItemIds) === $originalCartItemCount) {
                $cart->cart_status = Cart::STATUS_CONVERTED;
                $cart->save();
            } else {
                $cart->items()->whereIn('cart_item_id', $includedCartItemIds)->delete();
                $cart->cart_status = Cart::STATUS_ACTIVE;
                $cart->save();
            }

            // create payment (DOKU) inside the order transaction
            $this->gateway->createTransaction($order);

            $freshOrder = $order->fresh(['items', 'payment']);
            $freshOrder->checkout_warnings = $warnings;

            return $freshOrder;
        });
    }

    /**
     * Use a non-empty snapshot value, otherwise fall back (empty string must not override).
     */
    protected function pick(array $snapshot, string $key, ?string $default): ?string
    {
        $value = $snapshot[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    protected function generateOrderNumber(): string
    {
        return 'OG-'.now()->format('Ymd').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
    }
}
