# YMLK Favorites

Developed by [YMLK Technologies](https://ymlktechnologies.com).

A lightweight favourites (wishlist) plugin for WooCommerce stores.

## How it works
- **Guests**: tapping the heart saves the product in the shopper's browser (localStorage). No account needed and no server load.
- **Logged-in customers**: favourites are saved to their account (user meta `_ymlk_favorites`), so they follow them across devices.
- **Guest who logs in**: anything saved as a guest is merged into their account automatically.
- When a customer logs out, their list is cleared from that browser (privacy on shared computers).

## What shoppers see
- A heart on every product card (WooCommerce loops, UAE / ShopLentor / block product grids) and an "Add to favourites" button on product pages.
- A red heart in the header (optional counter, off by default) (Astra, next to the account icon) — or place `[ymlk_favorites_icon]` anywhere.
- A Favourites page (`[ymlk_favorites]`) with photo, price, stock, Add to cart and Remove.

## Settings
WooCommerce › YMLK Favorites: name shown to shoppers, favourites page, header icon on/off, header counter on/off, product-page button on/off, heart colour (default red), Favourites page colour (default: the site's own main colour).

## Updates
Releases are published from this repository: bump the version in `ymlk-favorites.php` and `update.json`, upload the zip to `releases/`. Sites check for updates automatically.
