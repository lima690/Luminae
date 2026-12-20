# 🌸 Luminae

### Your Personal Space for Memories, Emotions & Finance

Luminae is a personal lifestyle and memory management web application designed to help users organize their daily emotions, preserve meaningful memories, manage finances, and keep track of important relationships in one place.

The application provides a personalized dashboard with different tools for maintaining a more organized and meaningful daily life.

---

## ✨ Key Features

- **Personalized Dashboard:** Get an overview of activities, highlights, and recent entries.
- **Mood Tracking:** Record emotions and explore mood distribution.
- **Mood Calendar:** Visualize mood history through a calendar.
- **Memory Journal:** Create, edit, and manage personal moments with different emotions.
- **Photo Gallery:** Keep personal memories and photos organized.
- **Budget Management:** Track income, expenses, and savings.
- **Money Journal:** Add and review financial transactions.
- **Special People:** Organize information about important people in your life.
- **Settings:** Access account and application settings.
- **User Authentication:** Register, log in, and securely log out.

---

## 🛠️ Tech Stack

| Technology | Purpose |
|---|---|
| PHP | Backend development |
| MySQL | Database management |
| HTML | Web page structure |
| CSS | Styling and layout |
| JavaScript | Frontend interactions |
| XAMPP | Local development environment |

---

## 📸 Application Screenshots

### 1. Dashboard Overview

![Dashboard](./screenshots/Dashboard.png)

### 2. Mood Summary

![Mood Summary](./screenshots/mood-summary.png)

### 3. Mood Calendar

![Mood Calendar](./screenshots/mood-calendar.png)

### 4. Moments & Memory Journal

![Moments](./screenshots/moments.png)

### 5. Budget Overview

![Budget Overview](./screenshots/budget-overview.png)

### 6. Money Journal

![Money Journal](./screenshots/money-journal.png)

---

## 📂 Project Structure
Luminae/
│
├── assets/
│   ├── style.css
│   ├── cat.png
│   └── cat1.png
│
├── database/
│   └── schema.sql
│
├── includes/
│   ├── auth.php
│   ├── header.txt
│   └── footer.txt
│
├── moments/
│   ├── add.php
│   ├── delete.php
│   ├── edit.php
│   ├── update.txt
│   └── ...
│
├── screenshots/
│   ├── dashboard.png
│   ├── mood-summary.png
│   ├── mood-calendar.png
│   ├── moments.png
│   ├── budget-overview.png
│   └── money-journal.png
│
├── uploads/
│   ├── gallery/
│   ├── profile/
│   └── special/
│
├── index.php
├── login.php
├── register.php
├── dashboard.php
├── mood.php
├── moments.php
├── memory_capsule.php
├── budget.php
├── profile.php
├── special.php
├── settings.php
├── logout.php
├── loading.php
└── README.md

## ⚙️ Installation & Setup

### Prerequisites

- XAMPP
- PHP
- MySQL
- A web browser

### Steps

1. Clone the repository:

   ```bash
   git clone https://github.com/lima690/Luminae.git
   ```

2. Move the project folder into XAMPP's `htdocs` directory.

3. Start Apache and MySQL from the XAMPP Control Panel.

4. Open phpMyAdmin:

   ```text
   http://localhost/phpmyadmin
   ```

5. Create a database named `luminae_db`.

6. Import the SQL file located at:

   ```text
   database/schema.sql
   ```

7. Create a `config` folder in the project root if it does not already exist.

8. Inside the `config` folder, create a file named `db.php` and configure your local MySQL connection:

```php
<?php
$conn = new mysqli("127.0.0.1", "root", "", "luminae_db", 3307);

if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}
?>
```

**Note:** Update the database username, password, and port according to your local MySQL configuration. This file is excluded from the GitHub repository for security reasons.

## 🚀 How to Use

1. Open the application in your browser.
2. Register a user account or log in.
3. Explore the dashboard.
4. Record your daily moods and personal moments.
5. Manage your income and expenses through the budget section.
6. Organize memories and important people.

---

## 🔮 Future Improvements

Some possible directions for future development:

- Improved data visualization and analytics.
- More advanced personal insights.
- Enhanced user experience and accessibility.
- Additional customization options.

---

## 👩‍💻 Author

**Developed as a personal web development project.**

---

⭐ If you find Luminae interesting, feel free to explore the repository!
