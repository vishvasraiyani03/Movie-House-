# 1. Title Page
**Project Name:** Movie House (Movie and Series Streaming Platform)
**Developed By:** [Your Name]
**Date:** [Current Date]

---

# 2. Introduction of Project
Movie House is a comprehensive web-based platform designed for streaming movies and television series. It provides users with a vast library of entertainment content, allowing them to browse, review, and stream their favorite videos seamlessly. The platform supports a subscription-based model with multiple plans, offering features like HD streaming, multi-device support, and exclusive content. Administrators have a dedicated dashboard to manage users, movies, series episodes, reviews, and subscriptions.

---

# 3. SDLC (Software Development Life Cycle)

## a. Problem Definition
Traditional media consumption requires physical copies or fixed broadcast schedules. While digital streaming exists, there is a need for a unified, user-friendly, and cost-effective platform that caters to both movie and series enthusiasts with flexible subscription models and robust administrative control.

## b. Objective of Project
- To develop a scalable and responsive streaming platform.
- To implement a secure user authentication and authorization system.
- To provide flexible subscription plans with secure payment gateways.
- To offer an intuitive admin panel for content and user management.
- To ensure high-performance video delivery and an engaging user experience.

## c. Requirement Specification (Question & Answer)
**Q: Who are the primary users of the system?**
A: The primary users are general viewers (Users) and platform managers (Admins).

**Q: What features are available to the users?**
A: Users can register, log in, subscribe to plans, browse movies/series, stream videos, and leave reviews.

**Q: How is the content managed?**
A: Admins can add, edit, and delete movies, series, seasons, and episodes. They also manage user subscriptions and reviews.

**Q: What are the security measures?**
A: Passwords are encrypted, and access to premium content is restricted to active subscribers.

## d. Requirement Gathering (Fact Finding)
- **Interviews:** Conducted with potential users to understand their streaming preferences.
- **Market Analysis:** Analyzed existing platforms like Netflix and Amazon Prime to identify essential features.
- **Feasibility Study:** Evaluated technical and economic feasibility for hosting video content and managing subscriptions.

---

# 4. Profile Page
The profile page serves as a personalized dashboard for the user. It displays:
- User's name and email address.
- Current active subscription plan and its expiration date.
- Option to upgrade or renew subscriptions.
- Payment history and transaction details.

---

# 5. Hardware & Software Requirements

**Hardware Requirements:**
- **Server:** Minimum 4GB RAM, 2 Core CPU, 100GB SSD (for media storage).
- **Client:** Any device with a modern web browser and internet connection.

**Software Requirements:**
- **Operating System:** Windows / Linux / macOS (Server), Any (Client)
- **Web Server:** Apache / Nginx (XAMPP for local development)
- **Database:** MySQL
- **Backend Language:** PHP
- **Frontend Technologies:** HTML, CSS, JavaScript
- **Browser:** Google Chrome, Mozilla Firefox, Safari, Edge

---

# 6. Project Structure
```text
movie_house/
├── admin/                  # Admin panel pages and scripts
├── assets/                 # CSS, JS, and image files
├── auth/                   # Authentication scripts (login/register)
├── config/                 # Database configuration
├── services/               # Backend services (e.g., upload chunking)
├── user/                   # User dashboard and streaming pages
├── uploads/                # Directory for uploaded media and posters
├── database_setup.sql      # Initial database schema
├── index.php               # Main landing page
└── ... (other files)
```

---

# 7. Data Dictionary

**1. Table: `users`**
| Field | Type | Description |
|---|---|---|
| id | INT(11) | Primary Key, Auto Increment |
| name | VARCHAR(100) | User's full name |
| email | VARCHAR(100) | User's email address |
| password | VARCHAR(255) | Hashed password |
| role | ENUM | 'user' or 'admin' |
| is_subscribed | TINYINT(1) | Subscription status |

**2. Table: `movies`**
| Field | Type | Description |
|---|---|---|
| id | INT(11) | Primary Key |
| title | VARCHAR(255) | Movie title |
| genre | VARCHAR(100) | Movie genre |
| release_year | INT(4) | Year of release |
| movie_link | VARCHAR(255) | Link to stream the movie |

**3. Table: `subscription_plans`**
| Field | Type | Description |
|---|---|---|
| id | INT(11) | Primary Key |
| name | VARCHAR(100) | Plan Name (e.g., Basic, Pro) |
| price | DECIMAL(10,2) | Price of the plan |
| duration_days | INT(11) | Validity in days |
| features | TEXT | Plan features (JSON) |

---

# 8. DFD Diagram (Level 0 & 1)

**Level 0 DFD (Context Diagram)**
```mermaid
graph LR
    User([User]) -- "Registration, Payment, Reviews" --> System[Movie House System]
    System -- "Video Stream, Subscription Status" --> User
    Admin([Admin]) -- "Manage Content & Users" --> System
    System -- "Reports" --> Admin
```

---

# 9. ER Diagram (Entity Relationship Diagram)
```mermaid
erDiagram
    USERS ||--o{ REVIEWS : "writes"
    USERS ||--o{ USER_SUBSCRIPTIONS : "has"
    USERS ||--o{ PAYMENT_TRANSACTIONS : "makes"
    MOVIES ||--o{ REVIEWS : "receives"
    SERIES ||--o{ SEASONS : "contains"
    SEASONS ||--o{ EPISODES : "contains"
    SUBSCRIPTION_PLANS ||--o{ USER_SUBSCRIPTIONS : "defines"
```

---

# 10. UML Diagram

## a. Use Case Diagram
```mermaid
graph LR
    U((User)) --> Login(Login/Register)
    U --> Browse(Browse Content)
    U --> Stream(Stream Video)
    U --> Subscribe(Subscribe to Plan)
    
    A((Admin)) --> ManageC(Manage Content)
    A --> ManageU(Manage Users)
    A --> ManageS(Manage Subscriptions)
```

## b. Activity Diagram (User Streaming Video)
```mermaid
stateDiagram-v2
    [*] --> Login
    Login --> BrowseContent
    BrowseContent --> SelectVideo
    SelectVideo --> CheckSubscription
    CheckSubscription --> StreamVideo: Subscribed
    CheckSubscription --> PromptPayment: Not Subscribed
    PromptPayment --> MakePayment
    MakePayment --> StreamVideo: Success
    StreamVideo --> [*]
```

## c. Sequence Diagram (User Login)
```mermaid
sequenceDiagram
    actor User
    participant Frontend
    participant Backend
    participant Database
    
    User->>Frontend: Enter Credentials
    Frontend->>Backend: POST /login
    Backend->>Database: Query User by Email
    Database-->>Backend: Return User Record
    Backend->>Backend: Verify Password Hash
    Backend-->>Frontend: Session Token / Cookie
    Frontend-->>User: Redirect to Dashboard
```



---

# 11. Software Testing
- **Unit Testing:** Testing individual components like login function, video upload script, and payment calculation.
- **Integration Testing:** Ensuring the backend PHP scripts correctly interact with the MySQL database.
- **System Testing:** End-to-end testing of the entire application, from registration to streaming a video.
- **User Acceptance Testing (UAT):** Testing performed by a select group of users to verify the platform meets their expectations.

---

# 12. Advantage & Disadvantage

**Advantages:**
- 24/7 access to entertainment from any location.
- Multiple subscription tiers catering to different budgets.
- User-friendly interface for seamless navigation.
- Centralized admin panel for easy content management.

**Disadvantages:**
- Requires a stable and fast internet connection for streaming.
- High server cost for hosting and streaming large video files.
- Vulnerable to piracy if video content is not properly DRM protected.

---

# 13. Screenshots
*(Placeholder for actual project screenshots - you can insert them here when ready)*

**a. Homepage**
*(Insert Homepage Screenshot Here)*

**b. Login Page**
*(Insert Login Page Screenshot Here)*
