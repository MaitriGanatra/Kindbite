# 🍽️ KindBite: Food Sharing & Donation Platform

KindBite is a dynamic web application built to combat food waste and hunger within a community. It connects users with surplus food (donors) to those in need (requesters) through a safe, moderated, and interactive platform.

This project is built from the ground up using PHP, MySQL, and JavaScript, and includes a full-featured admin panel, a private messaging system, and a user rating system.

**<img width="1869" height="866" alt="image" src="https://github.com/user-attachments/assets/01fd6a5f-3ac5-4f64-80a4-7ab338fd82ee" />**

## ✨ Features

The platform is divided into three main parts: User, Community, and Admin.

### 👤 User & Donation Features
* **User Accounts:** Secure user registration and login (with password hashing).
* **Password Reset:** "Forgot Password" functionality.
* **Donate Food:** Donors can post food donations, including details, quantity, and an image upload.
* **Request Food:** Requesters can make a general post asking for a specific food type.
* **Search & Filter:** Users can search the "Available Donations" page by food type and location.
* **Image Uploads:** Donations and "Thank You" posts support image uploads.
* **Profile Page:** Users have a public profile that shows their donation stats and badges.
* **Edit Profile:** Users can update their username, email, and password.

### 💬 Community & Safety Features
* **Private Messaging:** A complete user-to-user private messaging system. Users can contact donors without revealing personal phone numbers.
* **User Rating System:** After a request is "fulfilled," requesters can leave a 1-5 star rating and a comment for the donor.
* **User Badges & Ranks:** Users earn badges on their profile ("Kind Heart," "Bronze Donor," etc.) based on their total number of donations.
* **AJAX Live Feed:** A "Live Feed" page that auto-refreshes every 10 seconds (using AJAX) to show all new donations and requests.
* **"Thank You" Wall:** A public-facing page where requesters can post a "thank you" message and photo for a donor, building a positive community.
* **Food Safety Page:** A static page with clear rules on what can and cannot be donated to ensure user safety.

### 🛡️ Admin Panel
* **Full Admin Dashboard:** A separate dashboard showing high-level stats (Total Users, Total Donations, Pending Requests, etc.).
* **User Management (CRUD):** Admin can view, edit, delete, and **ban/unban** any user.
* **Ban System:** Banned users are completely blocked from logging in.
* **Content Management:** Admin can view and delete any donation or request.
* **Message Moderation:** Admin can view all private conversations between users and delete any conversation that is inappropriate.
* **Report Generation:** A comprehensive reporting tool to generate and export `.xls` (Excel) reports for users, donations, requests, ratings, and messages based on a date range.

## 🛠️ Tech Stack

* **Backend:** PHP
* **Database:** MySQL
* **Frontend:** HTML5, CSS3, JavaScript (AJAX, Fetch API)
* **Authentication:** Session management with securely hashed passwords (Password Hashing API).

## 🚀 Getting Started

To run this project on your local machine, follow these steps:

### 1. Prerequisites
You will need a local server environment. **XAMPP** is highly recommended.
* [Download XAMPP](https://www.apachefriends.org/index.html) (Make sure it includes PHP, Apache, and MySQL).

### 2. Installation
1.  **Clone the repository** (or download the ZIP and extract it) into your `htdocs` folder:
    ```sh
    cd C:\xampp\htdocs
    git clone [https://github.com/YOUR_USERNAME/final](https://github.com/YOUR_USERNAME/final) project.git
    ```
    (If you downloaded a ZIP, just rename the extracted folder to `final project`)

2.  **Start XAMPP:** Open the XAMPP Control Panel and start the **Apache** and **MySQL** services.

3.  **Create the Database:**
    * Open your browser and go to `http://localhost/phpmyadmin/`.
    * Click on the **"Databases"** tab.
    * Create a new database and name it `kindbite`.
    * Click on the new `kindbite` database in the left sidebar.
    * Click the **"Import"** tab.
    * Click "Choose File" and select the `kindbite.sql` file included in this project.
    * Scroll down and click **"Import"**. This will create all the necessary tables.

4.  **Configure API Keys (Optional):**
    * The Geocoding feature (for the map) is currently removed. To re-add it, you would need an API key from a service like OpenWeatherMap and insert it into `donate.php`.

### 3. Accessing the Site
Once set up, you can access the site from your browser:

* **User/Donor/Requester Site:**
    * `http://localhost/final project/home1.php`
* **Admin Login:**
    * `http://localhost/final project/login.php?type=admin`

### 4. Creating an Admin Account
After you have imported the database, you will not have an admin account. Follow these simple steps to create one:

1.  **Register a New User:** Go to your project's `register.php` page (`http://localhost/final project/register.php`) and create a new, normal user account (e.g., `myadmin`, `admin@test.com`, `adminpass123`).
2.  **Open phpMyAdmin:** Go to `http://localhost/phpmyadmin/` and select your `kindbite` database.
3.  **Find Your User:** Click on the `users` table. Find the user you just registered.
4.  **Edit the User:** Click the **"Edit"** button for that user's row.
5.  **Change the Role:** Find the `role` column. Change the value from `user` to **`admin`**.
6.  **Save:** Scroll to the bottom and click the "Go" button to save.

You can now log in to the admin panel using the credentials you just created.

## License
This project is licensed under the MIT License.
