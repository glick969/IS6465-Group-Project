# Shopping cart and checkout use case (interactive)

## UC-S01 Shopping Cart and Checkout

**objective** Let a customer buy skis at current prices from the stock that is actually available.

**event** A customer decides to buy one or more pairs of skis.

**actors** Customer

**pre** A Customer with a customer profile is signed in. Active products with stock are in the catalog.

**post** Success: a Paid order, its lines, a simulated payment, and lower stock are saved together, and the cart is emptied.

**failure** Nothing is saved and the cart is kept, with a message explaining what changed.

### Main flow

1. Actor: In the catalog, select Add to cart for a product. System: Add one pair to this customer's cart if stock allows, and show the cart.
2. Actor: Change quantities or remove items, then select Review checkout. System: Check each quantity against available pairs and show the items, prices, and total for review.
3. Actor: Select Place demo order. System: In one transaction, recheck stock and the reviewed prices, then save the order, order lines at the price charged, the lower stock, and a simulated payment.
4. Actor: Review the receipt. System: Empty the cart and show the order number, date, status, items, and total.

### Alternatives

- **A1 Not enough stock** A quantity above the available pairs is refused; the cart shows how many are now available.
- **A2 Price or stock changed** If anything changed after the review, nothing is saved and the customer returns to the cart to review it again.
- **A3 Save failure** Roll back the transaction, keep the cart, and say the order could not be saved.
- **A4 Receipt privacy** A customer can only open their own receipts; any other order shows Order unavailable.
- **A5 No profile or wrong role** Customers without a profile return to the catalog; staff and visitors cannot use the cart.

Related: AD-S01. WF-S01, WF-S01R, WF-S01E, and WF-S01O. Pages shop/cart.php, checkout.php, and order.php. Rules: helper/shop.php.
