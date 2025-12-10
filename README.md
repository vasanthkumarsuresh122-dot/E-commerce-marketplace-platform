# ApexGP - Hybrid E-commerce Marketplace

A revolutionary hybrid e-commerce platform that combines B2C innovation with C2C trust through quality verification and gamification.

## Features

### 🛡️ Quality Verification Engine (QVE)
- AI-enhanced counterfeit detection
- Human verification for authenticity
- Trust scoring system
- Quality assurance for all products

### 🎮 Gamification System
- Points and rewards system
- Achievement badges
- User levels and progression
- Referral benefits

### 💬 Secure Messaging
- User-to-user messaging with admin approval
- Admin-to-user direct messaging
- Message moderation system
- Trust-based communication

### 🎨 Super Colorful Dashboard
- Modern gradient-based design
- Responsive layout
- Interactive animations
- Beautiful UI/UX

## Installation

### Prerequisites
- XAMPP (Apache, MySQL, PHP 7.4+)
- Web browser

### Setup Instructions

1. **Clone/Download the project**
   ```bash
   # Place the project in your XAMPP htdocs folder
   # Path: C:\xampp\htdocs\apexGP
   ```

2. **Database Setup**
   - Start XAMPP and ensure MySQL is running
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database schema:
     ```sql
   -- Run the SQL commands from database/schema.sql
   ```

3. **Database Configuration**
   - Edit `config/database.php` if needed:
   ```php
   $host = 'localhost';
   $dbname = 'apexgp_marketplace';
   $username = 'root';
   $password = ''; // Your MySQL password
   ```

4. **Access the Application**
   - Open your browser and navigate to: `http://localhost/apexGP`
   - Default admin credentials:
     - Email: admin@apexgp.com
     - Password: password

## User Roles

### Admin
- Product verification and approval
- User management
- Message moderation
- Analytics and reporting
- Quality verification oversight

### User
- Browse and search products
- Add products for sale
- Send messages (with admin approval)
- Earn points and badges
- Manage profile and achievements

## Key Components

### Database Schema
- **Users**: Authentication and user management
- **Products**: Product catalog with verification status
- **Messages**: Communication system with approval workflow
- **Quality Verifications**: AI and human verification records
- **Gamification**: Points, badges, and user activities
- **Categories**: Product categorization

### File Structure
```
apexGP/
├── admin/
│   ├── dashboard.php          # Admin dashboard
│   ├── messages.php           # Message management
│   └── approve_message.php    # Message approval API
├── user/
│   ├── dashboard.php          # User dashboard
│   ├── products.php           # Product browsing
│   ├── messages.php           # User messaging
│   └── add_product.php        # Add new products
├── assets/
│   └── css/
│       └── style.css          # Super colorful styling
├── config/
│   └── database.php           # Database configuration
├── includes/
│   └── functions.php          # Core functions
├── database/
│   └── schema.sql             # Database schema
├── index.php                  # Landing page
├── login.php                  # User login
├── register.php               # User registration
└── logout.php                 # Logout functionality
```

## Features in Detail

### Quality Verification Engine
- Products undergo AI analysis for authenticity
- Human experts review flagged items
- Verification scores and status tracking
- Trust indicators for buyers

### Gamification Elements
- **Points System**: Earn points for various activities
- **Badges**: Achievement recognition
- **Levels**: Progressive user advancement
- **Referrals**: Bonus points for bringing new users

### Messaging System
- Secure user-to-user communication
- Admin approval required for user messages
- Direct admin-to-user messaging
- Message history and tracking

### Colorful Design
- Gradient backgrounds and cards
- Animated elements and transitions
- Responsive design for all devices
- Modern UI components

## Usage

### For Users
1. Register an account
2. Browse products by category
3. Add products for sale
4. Send messages to other users
5. Earn points and badges
6. Build your reputation

### For Admins
1. Login with admin credentials
2. Review pending product verifications
3. Approve/reject user messages
4. Monitor user activities
5. Manage the platform

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework**: Bootstrap 5
- **Icons**: Font Awesome
- **Server**: Apache (XAMPP)

## Contributing

This is a prototype implementation of a hybrid e-commerce marketplace concept. The system demonstrates:

- Quality verification integration
- Gamification mechanics
- Secure messaging with moderation
- Modern, colorful UI design
- Scalable architecture

## License

This project is a demonstration of hybrid e-commerce concepts and is intended for educational purposes.

## Support

For questions or issues, please refer to the code documentation or create an issue in the project repository.

---

**ApexGP** - The Future of Hybrid E-commerce: Where B2C Innovation Meets C2C Trust
