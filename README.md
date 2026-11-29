<<<<<<< HEAD
# AJMVPS Hostel Management System (वसतिगृह व्यवस्थापन प्रणाली)
### अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर
*Motto: "तेजो ऽ सि तेजो मे देहि ।"*

---

## 📌 Project Overview
A complete, modern, and responsive **Hostel Management System** website built specifically with:
1. **Student Login**: Asks for **Hostel Room Number** and Student Roll No / Password. Displays personalized room details, bed allocation, roommates directory, fee balance, mess schedule, room maintenance complaints, and leave / digital gate pass applications.
2. **Admin / Warden Login**: Secure administration login for Chief Warden & Hostel Superintendent.
3. **Show All Data**: Full-featured admin dashboard showcasing:
   - Live KPI cards (Total Students, Rooms, Occupied/Vacant Beds, Maintenance Tickets, Leave Approvals, Fee Collection).
   - **Master All-Students Directory**: Complete table with instant search (by name, roll no, room no, phone), filters (by Room Number, Wing/Block, Fee status), sorting, and individual student dossiers.
   - **Visual Room Matrix**: Real-time room occupancy map (Room 101, 102, 103, 201, 202, etc.) showing full, partial, and empty rooms.
   - **Admit New Student**: Modal form to register students and assign rooms/beds.
   - **Complaints Manager**: Track and resolve student plumbing, electrical, and Wi-Fi tickets.
   - **Leave Approvals**: Approve or reject night-out and vacation passes.
   - **Fee Defaulters**: View and clear student balances.
   - **Notice Board Manager**: Broadcast official notices to student dashboards.
   - **Data Export & Print**: 1-click **Export to CSV** and **Print Master Report**.
4. **Official Logo**: Displayed prominently across the navbar, login portals, student ID cards, gate passes, and footer using the official AJMVPS emblem (`assets/logo.png`).

---

## 🚀 How to Run the Website

### Option 1: Direct in Browser (No setup or installation needed!)
Simply double-click `index.html` or open it with any web browser (Chrome, Edge, Firefox, Brave, Safari). All features, logins, and local storage data persistence will work immediately!

### Option 2: Using Node.js Local Server
If Node.js is installed on your computer:
```bash
# Open command prompt / terminal inside the hostel folder:
node server.js
```
Then open your browser at:
👉 **`http://localhost:3000`**

---

## 🔑 Login Credentials

### 1. Student Login (Asks Room Number)
Go to the **Student Login** screen and enter:
- **Hostel Room Number**: `101` (or `102`, `201`, `202`, `204`, etc.)
- **Roll No / Password**: `STU-101` (or `pass123`)

**Quick 1-Click Demo Resident Logins provided on screen:**
| Resident Name | Room Number | Bed | Block / Wing | Demo Password |
|---|---|---|---|---|
| **Rohan Patil** | **101** | Bed A | Shivaji Boys Wing | `pass123` or `STU-101` |
| **Aditya Deshmukh** | **101** | Bed B | Shivaji Boys Wing | `pass123` or `STU-101B` |
| **Saurabh Pawar** | **102** | Bed A | Shivaji Boys Wing | `pass123` or `STU-102` |
| **Sneha Shinde** | **201** | Bed A | Jijau Girls Wing | `pass123` or `STU-201` |
| **Pooja More** | **201** | Bed B | Jijau Girls Wing | `pass123` or `STU-201B` |
| **Tanvi Kale** | **204** | Bed A | Jijau Girls Wing | `pass123` or `STU-204` |

---

### 2. Admin Login (Show All Data)
Go to the **Admin Login** screen and enter:
- **Username / Email**: `admin`
- **Password**: `admin123`
*(Or click the **"Fill & Auto-Login as Admin"** button for instant access)*

---

## 📁 File Structure
```
c:\Users\Lenovo\Desktop\hostel\
├── index.html        # Main HTML5 application structure with all views & modals
├── style.css         # Modern, responsive CSS styling with variables & print layout
├── app.js            # State management, authentication, search, filters & actions
├── server.js         # Optional zero-dependency Node.js HTTP server
├── package.json      # NPM project metadata
├── README.md         # Comprehensive documentation & credentials guide
└── assets/
    └── logo.png      # Official AJMVPS Ahmednagar seal / logo
```

---

## ✨ Key Features
- **Zero-Friction Offline First**: Saves state directly to browser `localStorage` — admitted students, edited records, submitted complaints, and payments remain preserved across reloads.
- **Role-Based Views**: Seamless switching between Public Landing, Student Portal, and Admin Control Center with top session badge and quick logout.
- **Export & Print**: Clean printable views for student dossiers, official gate passes with QR simulation, and Excel-compatible CSV export for the entire student directory.
=======
# hostel
>>>>>>> 218af77e5856dd864d715a37b57129e74757e8ce
