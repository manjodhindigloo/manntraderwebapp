# Mann Traders: Project Structure (proposed)

```
manntraders/
├── public/                     # ONLY this folder is the web root
│   ├── index.php               # Home
│   ├── products.php            # Listing (category / brand / search / filters / sort)
│   ├── product.php             # Detail (?slug=)
│   ├── cart.php  checkout.php  order-success.php
│   ├── login.php register.php forgot-password.php reset-password.php logout.php
│   ├── account/                # profile, addresses, orders, order-detail, wishlist
│   ├── api/                    # AJAX endpoints (JSON): cart.php, wishlist.php, newsletter.php,
│   │                           #   search-suggest.php, coupon.php, razorpay-webhook.php
│   ├── assets/css  assets/js  assets/img
│   └── uploads/                # product/category/banner images (php execution disabled)
├── admin/                      # separate panel (own login + session name)
│   ├── index.php (dashboard)  login.php
│   ├── products/ categories/ brands/ orders/ customers/ coupons/ banners/
├── app/
│   ├── config/   config.php (reads .env), database.php (PDO singleton)
│   ├── core/     Auth.php Csrf.php Session.php Validator.php Upload.php Response.php Helpers.php
│   ├── models/   Product.php Category.php Cart.php Order.php User.php Coupon.php ...
│   └── services/ CheckoutService.php PaymentService.php (Razorpay) Mailer.php
├── views/
│   ├── partials/ header.php footer.php nav.php product-card.php breadcrumb.php banner.php
│   └── admin/    layout + partials
├── database/     schema.sql  seed.sql
├── .env          (DB creds, Razorpay keys; never committed)
└── .htaccess     (rewrites, deny access outside public/)
```

## Design system extracted from your reference
- **Stack:** Tailwind CSS, Material Symbols icons, Poppins (headings) + Commissioner (body) + Source Code Pro
- **Colors:** Brand Blue `#1E3A8A` (primary, top bar, footer), Orange `#F97316` (CTA, discount badge, cart count), page bg `#F4F3FA`, cards `#FFFFFF`, border `#C5C5D3`, success green `#15803D` (ratings), light-blue chip `#DCE1FF`
- **Radius:** 4 / 8 / 12 / 16 / 24 px; cards use 12px. Spacing scale 4-8-16-24-32, section gap 48, page margin 24
- **Layout:** max-w-7xl; announcement bar → sticky header (logo, rounded search, phone chip, login, wishlist, cart + orange badge) → category nav with orange "Offers" pill → breadcrumb → title + sort → 3/9 grid (filter sidebar + products) → blue 4-column footer
- **Product card:** image tile with "% OFF" pill and wishlist heart, brand label, 2-line title, green rating chip + count, bold price + struck MRP, "EMI from ₹X/month", full-width orange Add to Cart
- **Listing UX:** removable active-filter chips, mobile Filters button, "Clear All"
