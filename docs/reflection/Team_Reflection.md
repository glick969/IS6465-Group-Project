# Ethics and Critical Thinking in the Kitten Factory Application

Kitten Factory should make business information easy to use while keeping each person to the information they need. The app has three roles. Admins manage everything, including user accounts and the sales report. Employees manage products, raw materials, and customers, and can view the employee directory. Customers browse the catalog, check out, and see only their own orders. Manufacturing costs, responsible employees, and customer contact details never appear on customer pages. A request typed directly into the address bar gets an Access denied page.

Login is built to be fair to users and hard to abuse. Passwords are stored only as one-way hashes, so no one, including an administrator, can read them. A wrong username or password gets one general message that does not reveal whether the account exists. Five failed attempts pause sign-in for 30 seconds. Every form that changes data carries a CSRF token, the session ID changes at sign-in, and an idle session ends after 30 minutes. If an administrator disables an account, that person is signed out on their next page load.

Critical thinking shaped how records are removed/deleted. Products with order history are marked inactive, not deleted, and material requirements block a product's deletion. A raw material can be deleted only with zero stock, no product links, and no inventory history of any kind. Customers with orders keep their profiles. User accounts linked to an employee or customer are disabled rather than deleted. Employees with products, stock changes, or orders keep their records, and only their sign-in is disabled. Administrators cannot remove themselves or the last active Admin.

Records also need to stay honest over time. Stock cannot be overwritten. Every change needs a reason and is logged automatically under the signed-in employee, along with the time of the change. Changes that would take stock below zero are rejected. Material units lock once stock, history, or product links depend on them. Order lines keep the price charged at the time of sale, so later price changes do not rewrite past orders or the sales report.

Checkout is designed to treat customers fairly. If a price or the available stock changes between the cart and the order, the customer is sent back to review it before paying. Payment is simulated, and the app never asks for card details. Stock checks, the order, and the payment are saved together in one transaction. a failed order leaves nothing half-saved.

The interface should also help users correct mistakes without excluding them. Required fields have labels; money is marked in USD; product stock is measured in whole pairs. Validation retains entries and identifies fields needing correction. Status text accompanies color, focus indicators support keyboard navigation, and responsive layouts support small screens. These choices support accessibility, but further user and assistive-technology review is needed before claiming the interface is fully accessible.

The interface should help people fix mistakes. Fields have labels, money is shown in USD, and product stock is counted in whole pairs. When a form has errors, the app keeps what the user typed and marks the fields that need attention. Status badges use words as well as color, and layouts adjust for small screens. These choices support accessibility, but this is not fully tested, so we do not claim the app is fully accessible.

## Contributions and sources

This combined reflection draws on Qingtian's product, customer, and checkout work and Tyler's login, security, raw material, user management, employee, and sales report work. The individual midterm reflections remain in this folder.
