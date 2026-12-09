<p align="center">
  <img src="assets/images/logo.png" alt="Merchant Brothers Industrial Solutions Logo" width="240" />
</p>

<h1 align="center">Merchant Brothers</h1>

<p align="center">
  <strong>Precision in Every Industrial Part</strong><br/>
  B2B Industrial Automation, Electrical, Pneumatic &amp; Custom Manufacturing Platform
</p>

---

## About the Project

The **Merchant Brothers** web platform is a full-stack B2B industrial catalog, manufacturing showcase, and Request for Quotation (RFQ) system. It enables industrial buyers and procurement teams to browse technical product specifications, search by part number or brand, explore in-house manufacturing capabilities, interact with the **MB Assistant**, and submit quote or engineering support inquiries.

---

## Key Features

- **Smart Product Catalog & Search:** Live AJAX product search (`ajax_search.php`) with fuzzy matching, synonym expansion, brand/category/sub-category filtering, and part-number lookup.
- **MB Assistant:** Context-aware interactive sales & support widget grounded in the live MySQL catalog, supporting product comparisons, application recommendations, quote prefill handoffs, and session/IP rate limiting.
- **In-House Manufacturing Showcases:** Dedicated capability pages for Industrial Lighting, Anti-Vibration Rubber Pads, and Packaging Bags.
- **RFQ & Contact Workflows:** CSRF-protected Request for Quote (`inquiry.php`) and Contact (`contact.php`) forms with attachment validation, MOQ enforcement, email notifications, and admin alerts.
- **Security & SEO:** Prepared PDO queries, context-aware output escaping, `.htaccess` security headers and directory protection, custom error pages (`403`, `404`, `500`), and dynamic XML sitemap generation.

---

## Technology Stack

- **Backend:** PHP 8.2+ (PDO)
- **Database:** MySQL / MariaDB (`utf8mb4`)
- **Frontend:** HTML5, CSS3, Tailwind CSS, Vanilla JavaScript, Font Awesome
- **Server:** Apache HTTP Server (`mod_rewrite`, `mod_headers`, `mod_deflate`, `mod_expires`)

---

## Website Sections

| Section | Entry Point | Description |
| :--- | :--- | :--- |
| **Homepage** | `index.php` | Hero showcase, featured categories, industries served, and company overview |
| **About Us** | `about.php` | Company background, mission, and industrial supply capabilities |
| **Products Catalog** | `products.php` | Filterable catalog with category/sub-category tree, brand filters, and smart search |
| **Product Details** | `product.php` | Technical specifications, gallery, bulk MOQ rules, and direct RFQ prefill |
| **Industrial Lighting** | `manufacturing.php` | In-house LED flood, high-bay, street, and stadium lighting manufacturing |
| **Rubber Pad Manufacturing** | `rubber-pad-manufacturing.php` | Custom anti-vibration rubber mount & pad manufacturing |
| **Packaging Bag Manufacturing** | `packaging-bag-manufacturing.php` | Industrial protective & sludge filter bag manufacturing |
| **Request Quote (RFQ)** | `inquiry.php` | Structured B2B quote form with file attachment validation |
| **Contact Us** | `contact.php` | Direct engineering & sales support contact form |

---

## Admin Dashboard Overview

Located under `/admin/`, protected by session authentication, CSRF tokens, and login rate limiting:

- **Dashboard (`admin/dashboard.php`):** Live catalog, inquiry, contact message, and notification metrics.
- **Products (`admin/products/`):** Full CRUD management, image/gallery uploads, and dynamic sub-category loading.
- **Categories & Sub-Categories (`admin/categories/`, `admin/subcategories/`):** Hierarchical catalog organization and ordering.
- **Inquiries & Contact (`admin/inquiries/`, `admin/contact/`):** Lead tracking, read/unread status, reply status, and attachment review.
- **Notifications & Settings (`admin/notifications/`, `admin/settings/`):** Real-time admin alerts and site/SMTP configuration.
