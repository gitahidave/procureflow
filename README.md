# ProcureFlow: B2B Smart Procurement & Supplier Management System

ProcureFlow is a full-stack, enterprise-grade B2B procurement and supplier management SaaS platform. It streamlines corporate purchasing by digitizing the end-to-end procurement lifecycle—from itemized Request for Quotation (RFQ) creation and competitive vendor bidding to Purchase Order (PO) conversion and secure mobile money disbursements via the Safaricom M-Pesa Daraja API.

---

## 🚀 Key Features

* **SaaS Bootstrap Onboarding:** Automated tenant organization provisioning where the first registered user under a company domain automatically becomes the System `admin`.
* **Role-Based Access Control (RBAC):** Strict security boundaries and dedicated portals for four distinct user roles:
  * **System Admin (IT):** Manages staff provisioning, user roles, password resets, and platform audit logs.
  * **Procurement Officer (Buyer):** Creates itemized RFQs, establishes budget ceilings, and evaluates vendor quotes.
  * **Supplier (Vendor):** Browses open requisitions, submits itemized pricing quotes, and tracks active POs.
  * **Finance Admin:** Audits approved orders and authorizes mobile money disbursements.
* **Itemized Requisition & Bidding Engine:** Single-page asynchronous Vue.js components allowing dynamic line-item management and real-time bid evaluation.
* **M-Pesa Daraja API Integration:** Secure STK Push payment authorization for vendor settlements paired with asynchronous webhook callbacks.
* **Asynchronous Email Queues:** Non-blocking background mail dispatchers for registration, RFQ bid awards, and PO receipts.
* **In-App Analytics & Help Center:** Real-time KPI summary cards, monthly expenditure bar charts, top vendor leaderboards, and an interactive role-based user guide.

---

## 🛠️ Technology Stack

* **Backend:** Laravel 11/12 (PHP)
* **Frontend:** Vue.js 3, Inertia.js, Tailwind CSS, Vite
* **Database & ORM:** MySQL, Eloquent ORM
* **Authentication:** Laravel Breeze & Sanctum SPA stateful session cookies
* **Payment Gateway:** Safaricom M-Pesa Daraja API (Sandbox / Live)
* **Queue & Mail Service:** Laravel Queue Workers, Mailtrap / SMTP

---

## 📁 Core Database Schema (6 Core Tables)

1. **`users`**: Manages credentials, company profiles, M-Pesa phone numbers, and RBAC roles (`admin`, `buyer`, `supplier`, `finance_admin`).
2. **`rfqs`**: Stores corporate purchasing requisitions, budgets, and deadlines.
3. **`items`**: 1-to-many relationship with RFQs, capturing individual line-item descriptions, quantities, and target unit prices.
4. **`bids`**: Tracks supplier proposals, quoted amounts, delivery timelines, and proposal notes.
5. **`purchase_orders`**: Formally binds awarded bids to buyer and supplier accounts.
6. **`payments`**: Records financial transactions, M-Pesa receipt references, and STK push callback statuses.

---

## ⚙️ Installation & Local Setup

### **Prerequisites**
* PHP 8.2+ & Composer
* Node.js & NPM
* MySQL Server
* Git & Ngrok (for M-Pesa webhook callback tunneling)

### **1. Clone the Repository**
```bash
git clone https://github.com/gitahidave/procureflow.git
cd procureflow
```

### **2. Install Dependencies**
```bash
composer install
npm install
```

### **3. Environment Configuration**
Copy the example environment file and configure your local database and API credentials:
```bash
cp .env.example .env
php artisan key:generate
```

Update your `.env` file with MySQL and M-Pesa Sandbox credentials:
```env
DB_DATABASE=procureflow
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

MPESA_ENV=sandbox
MPESA_CONSUMER_KEY=your_daraja_consumer_key
MPESA_CONSUMER_SECRET=your_daraja_consumer_secret
MPESA_SHORTCODE=174379
MPESA_PASSKEY=your_lipa_na_mpesa_passkey
MPESA_CALLBACK_URL=https://your-ngrok-subdomain.ngrok-free.app/api/mpesa/callback
```

### **4. Run Migrations & Seeders**
```bash
php artisan migrate --seed
```

### **5. Start Development Servers**
Run the following commands concurrently in separate terminal windows:

* **Laravel Built-in Server:**
  ```bash
  php artisan serve
  ```
* **Vite Asset Bundler:**
  ```bash
  npm run dev
  ```
* **Background Queue Worker (for emails & jobs):**
  ```bash
  php artisan queue:work
  ```

---

## 🧪 Testing the Workflows

1. **SaaS Admin Onboarding:** Navigate to `/register` and create an account. As the first user for your company, you will automatically be assigned the `admin` role and gain access to the **Admin Panel** to provision staff.
2. **Procurement Lifecycle:** 
   * Log in as a **Buyer** to publish an itemized RFQ.
   * Log in as a **Supplier** to submit a competitive quote.
   * Switch back to the **Buyer** account to award the bid and generate a Purchase Order (triggers a queued email notification).
3. **M-Pesa Settlement:** Log in as a **Finance Admin**, view the **Purchase Orders** tab, and click **"Pay via M-Pesa"** to trigger the Daraja STK Push integration.

---

## 🛡️ Security & Compliance

* Password hashing via Bcrypt.
* CSRF protection and stateful session authentication via Laravel Sanctum.
* Strict Role-Based Access Control (RBAC) middleware protecting all operational endpoints.
* Sanitized SQL queries handled natively through Eloquent ORM protecting against SQL injection.

---

## 📄 License

This project is developed as part of the Diploma in Fullstack Software Development at the Institute of Software Technologies.
