/**
 * AJMVPS HOSTEL MANAGEMENT SYSTEM - MAIN LOGIC
 * Ahmednagar Jilha Maratha Vidya Prasarak Samaj
 * Student & Admin Portal with Real-time Data Management
 */

// ==========================================================================
// 1. DEFAULT SEED DATA
// ==========================================================================

const DEFAULT_ROOMS = [
  { roomNumber: "101", block: "Shivaji Boys Wing", floor: "1st Floor", capacity: 2, type: "Double Sharing AC", status: "Full" },
  { roomNumber: "102", block: "Shivaji Boys Wing", floor: "1st Floor", capacity: 2, type: "Double Sharing AC", status: "Full" },
  { roomNumber: "103", block: "Shivaji Boys Wing", floor: "1st Floor", capacity: 3, type: "Triple Sharing Non-AC", status: "Partial" },
  { roomNumber: "104", block: "Shivaji Boys Wing", floor: "1st Floor", capacity: 3, type: "Triple Sharing Non-AC", status: "Partial" },
  { roomNumber: "201", block: "Jijau Girls Wing", floor: "2nd Floor", capacity: 2, type: "Double Sharing AC", status: "Full" },
  { roomNumber: "202", block: "Jijau Girls Wing", floor: "2nd Floor", capacity: 2, type: "Double Sharing AC", status: "Full" },
  { roomNumber: "203", block: "Jijau Girls Wing", floor: "2nd Floor", capacity: 3, type: "Triple Sharing Non-AC", status: "Partial" },
  { roomNumber: "204", block: "Jijau Girls Wing", floor: "2nd Floor", capacity: 2, type: "Double Sharing Non-AC", status: "Full" },
  { roomNumber: "301", block: "Sahyadri PG Wing", floor: "3rd Floor", capacity: 2, type: "Double Sharing AC", status: "Partial" },
  { roomNumber: "302", block: "Sahyadri PG Wing", floor: "3rd Floor", capacity: 2, type: "Double Sharing AC", status: "Empty" }
];

const DEFAULT_STUDENTS = [
  {
    id: "STU-101",
    name: "Rohan Patil",
    rollNo: "STU-101",
    password: "pass123",
    roomNumber: "101",
    bed: "Bed A",
    block: "Shivaji Boys Wing",
    floor: "1st Floor",
    course: "B.Tech Computer Engg (3rd Year)",
    gender: "Male",
    phone: "+91 98221 23456",
    parentPhone: "+91 94220 98765",
    joinDate: "12 Aug 2024",
    feeTotal: 45000,
    feePaid: 30000,
    feeStatus: "Pending",
    bloodGroup: "O+",
    address: "Sangamner, Dist. Ahmednagar",
    guardianName: "Balasaheb Patil"
  },
  {
    id: "STU-101B",
    name: "Aditya Deshmukh",
    rollNo: "STU-101B",
    password: "pass123",
    roomNumber: "101",
    bed: "Bed B",
    block: "Shivaji Boys Wing",
    floor: "1st Floor",
    course: "B.Tech IT (3rd Year)",
    gender: "Male",
    phone: "+91 98224 56789",
    parentPhone: "+91 94221 34567",
    joinDate: "15 Aug 2024",
    feeTotal: 45000,
    feePaid: 45000,
    feeStatus: "Paid",
    bloodGroup: "B+",
    address: "Rahuri, Dist. Ahmednagar",
    guardianName: "Vilas Deshmukh"
  },
  {
    id: "STU-102",
    name: "Saurabh Pawar",
    rollNo: "STU-102",
    password: "pass123",
    roomNumber: "102",
    bed: "Bed A",
    block: "Shivaji Boys Wing",
    floor: "1st Floor",
    course: "B.Tech Mechanical (2nd Year)",
    gender: "Male",
    phone: "+91 98230 11223",
    parentPhone: "+91 94230 44556",
    joinDate: "10 Aug 2024",
    feeTotal: 45000,
    feePaid: 45000,
    feeStatus: "Paid",
    bloodGroup: "A+",
    address: "Shrirampur, Dist. Ahmednagar",
    guardianName: "Sambhaji Pawar"
  },
  {
    id: "STU-102B",
    name: "Aniket Gaikwad",
    rollNo: "STU-102B",
    password: "pass123",
    roomNumber: "102",
    bed: "Bed B",
    block: "Shivaji Boys Wing",
    floor: "1st Floor",
    course: "B.Tech Civil Engg (2nd Year)",
    gender: "Male",
    phone: "+91 98235 66778",
    parentPhone: "+91 94235 88990",
    joinDate: "10 Aug 2024",
    feeTotal: 45000,
    feePaid: 25000,
    feeStatus: "Pending",
    bloodGroup: "AB+",
    address: "Shevgaon, Dist. Ahmednagar",
    guardianName: "Dattatraya Gaikwad"
  },
  {
    id: "STU-103",
    name: "Pratik Shinde",
    rollNo: "STU-103",
    password: "pass123",
    roomNumber: "103",
    bed: "Bed A",
    block: "Shivaji Boys Wing",
    floor: "1st Floor",
    course: "B.Tech Electronics (1st Year)",
    gender: "Male",
    phone: "+91 98212 99887",
    parentPhone: "+91 94212 66554",
    joinDate: "20 Aug 2024",
    feeTotal: 40000,
    feePaid: 40000,
    feeStatus: "Paid",
    bloodGroup: "O+",
    address: "Parner, Dist. Ahmednagar",
    guardianName: "Ashok Shinde"
  },
  {
    id: "STU-103B",
    name: "Omkar Kadam",
    rollNo: "STU-103B",
    password: "pass123",
    roomNumber: "103",
    bed: "Bed B",
    block: "Shivaji Boys Wing",
    floor: "1st Floor",
    course: "B.Tech Electronics (1st Year)",
    gender: "Male",
    phone: "+91 98219 44332",
    parentPhone: "+91 94219 11223",
    joinDate: "22 Aug 2024",
    feeTotal: 40000,
    feePaid: 20000,
    feeStatus: "Pending",
    bloodGroup: "B+",
    address: "Nevasa, Dist. Ahmednagar",
    guardianName: "Ramesh Kadam"
  },
  {
    id: "STU-201",
    name: "Sneha Shinde",
    rollNo: "STU-201",
    password: "pass123",
    roomNumber: "201",
    bed: "Bed A",
    block: "Jijau Girls Wing",
    floor: "2nd Floor",
    course: "B.Tech Computer Engg (3rd Year)",
    gender: "Female",
    phone: "+91 97654 32100",
    parentPhone: "+91 94222 11223",
    joinDate: "12 Aug 2024",
    feeTotal: 45000,
    feePaid: 45000,
    feeStatus: "Paid",
    bloodGroup: "A+",
    address: "Kopargaon, Dist. Ahmednagar",
    guardianName: "Sudhakar Shinde"
  },
  {
    id: "STU-201B",
    name: "Pooja More",
    rollNo: "STU-201B",
    password: "pass123",
    roomNumber: "201",
    bed: "Bed B",
    block: "Jijau Girls Wing",
    floor: "2nd Floor",
    course: "B.Tech AI & Data Science (3rd Year)",
    gender: "Female",
    phone: "+91 97651 88776",
    parentPhone: "+91 94228 55443",
    joinDate: "14 Aug 2024",
    feeTotal: 45000,
    feePaid: 35000,
    feeStatus: "Pending",
    bloodGroup: "O+",
    address: "Karjat, Dist. Ahmednagar",
    guardianName: "Pandurang More"
  },
  {
    id: "STU-202",
    name: "Rutuja Jagtap",
    rollNo: "STU-202",
    password: "pass123",
    roomNumber: "202",
    bed: "Bed A",
    block: "Jijau Girls Wing",
    floor: "2nd Floor",
    course: "MCA (1st Year)",
    gender: "Female",
    phone: "+91 97659 44332",
    parentPhone: "+91 94229 88776",
    joinDate: "18 Aug 2024",
    feeTotal: 45000,
    feePaid: 45000,
    feeStatus: "Paid",
    bloodGroup: "B+",
    address: "Jamkhed, Dist. Ahmednagar",
    guardianName: "Babasaheb Jagtap"
  },
  {
    id: "STU-202B",
    name: "Aishwarya Thorat",
    rollNo: "STU-202B",
    password: "pass123",
    roomNumber: "202",
    bed: "Bed B",
    block: "Jijau Girls Wing",
    floor: "2nd Floor",
    course: "MCA (1st Year)",
    gender: "Female",
    phone: "+91 97652 33445",
    parentPhone: "+91 94225 66778",
    joinDate: "18 Aug 2024",
    feeTotal: 45000,
    feePaid: 45000,
    feeStatus: "Paid",
    bloodGroup: "O+",
    address: "Akole, Dist. Ahmednagar",
    guardianName: "Bhausaheb Thorat"
  },
  {
    id: "STU-204",
    name: "Tanvi Kale",
    rollNo: "STU-204",
    password: "pass123",
    roomNumber: "204",
    bed: "Bed A",
    block: "Jijau Girls Wing",
    floor: "2nd Floor",
    course: "B.Pharmacy (Final Year)",
    gender: "Female",
    phone: "+91 97658 11229",
    parentPhone: "+91 94226 77889",
    joinDate: "05 Aug 2024",
    feeTotal: 42000,
    feePaid: 42000,
    feeStatus: "Paid",
    bloodGroup: "A+",
    address: "Pathardi, Dist. Ahmednagar",
    guardianName: "Kishor Kale"
  },
  {
    id: "STU-301",
    name: "Digvijay Bhapkar",
    rollNo: "STU-301",
    password: "pass123",
    roomNumber: "301",
    bed: "Bed A",
    block: "Sahyadri PG Wing",
    floor: "3rd Floor",
    course: "M.Tech Design Engg (2nd Year)",
    gender: "Male",
    phone: "+91 98228 77665",
    parentPhone: "+91 94227 44332",
    joinDate: "02 Aug 2024",
    feeTotal: 50000,
    feePaid: 50000,
    feeStatus: "Paid",
    bloodGroup: "O+",
    address: "Nagar City, Ahmednagar",
    guardianName: "Shivajirao Bhapkar"
  }
];

const DEFAULT_COMPLAINTS = [
  {
    id: "TCK-1001",
    studentId: "STU-101",
    studentName: "Rohan Patil",
    roomNumber: "101",
    category: "Electrical",
    title: "Ceiling fan making clicking noise at speed 4",
    description: "The fan in room 101 vibrates and makes noise since yesterday evening.",
    priority: "Normal",
    date: "28 Nov 2026, 09:30 AM",
    status: "In Progress",
    remarks: "Electrician assigned (Mr. Shinde) for inspection today afternoon."
  },
  {
    id: "TCK-1002",
    studentId: "STU-201",
    studentName: "Sneha Shinde",
    roomNumber: "201",
    category: "Plumbing",
    title: "Washroom tap dripping slowly",
    description: "Cold water tap in bathroom 201 has minor washer leakage.",
    priority: "Normal",
    date: "27 Nov 2026, 04:15 PM",
    status: "Resolved",
    remarks: "Washer replaced by hostel plumber. Leak fixed."
  },
  {
    id: "TCK-1003",
    studentId: "STU-102B",
    studentName: "Aniket Gaikwad",
    roomNumber: "102",
    category: "Wi-Fi / Internet",
    title: "Weak Wi-Fi signal in corner of Room 102",
    description: "Access point 1st-floor disconnects frequently inside room 102.",
    priority: "Urgent",
    date: "29 Nov 2026, 11:00 AM",
    status: "Pending",
    remarks: "Pending IT department router reboot."
  }
];

const DEFAULT_LEAVES = [
  {
    id: "PASS-201",
    studentId: "STU-101",
    studentName: "Rohan Patil",
    roomNumber: "101",
    type: "Weekend Home Visit",
    from: "2026-12-05T17:00",
    to: "2026-12-07T21:00",
    destination: "Sangamner, Home",
    reason: "Family wedding ceremony attendance",
    parentPhone: "+91 94220 98765",
    status: "Approved",
    date: "28 Nov 2026"
  },
  {
    id: "PASS-202",
    studentId: "STU-201B",
    studentName: "Pooja More",
    roomNumber: "201",
    type: "Night-Out",
    from: "2026-11-30T18:00",
    to: "2026-12-01T08:00",
    destination: "Local Guardian residence, Savedi, Ahmednagar",
    reason: "Staying with maternal uncle for academic exam prep",
    parentPhone: "+91 94228 55443",
    status: "Pending",
    date: "29 Nov 2026"
  }
];

const DEFAULT_NOTICES = [
  {
    id: 1,
    title: "Mandatory Semester Room Inspection",
    category: "Discipline",
    priority: "Important",
    date: "29 Nov 2026",
    body: "All residents are informed that the chief warden along with the inspection committee will conduct the quarterly room hygiene, electrical safety, and inventory audit this Saturday from 10:00 AM onwards. Keep your rooms orderly."
  },
  {
    id: 2,
    title: "Hostel Fee Semester Installment Due Date",
    category: "General",
    priority: "High Alert",
    date: "27 Nov 2026",
    body: "Students with pending hostel dues must clear their remaining balance before the 10th of next month via the online portal to avoid a late fee penalty."
  },
  {
    id: 3,
    title: "Special Sunday Feast & Feedback Session",
    category: "Mess",
    priority: "Normal",
    date: "25 Nov 2026",
    body: "This Sunday's special lunch features traditional Puran Poli and Katachi Amti. The Mess Committee feedback register will be available at the counter for resident suggestions."
  }
];

// ==========================================================================
// 2. STATE INITIALIZATION & LOCALSTORAGE SYNC
// ==========================================================================

const STORAGE_KEY = "ajmvps_hostel_master_data_v1";

let state = {
  students: [],
  rooms: [],
  complaints: [],
  leaves: [],
  notices: [],
  currentUser: null, // { role: 'student'|'admin', data: {...} }
  currentSort: { key: 'rollNo', asc: true },
  filters: {
    room: "",
    block: "",
    feeStatus: "",
    search: ""
  }
};

function loadState() {
  const saved = localStorage.getItem(STORAGE_KEY);
  if (saved) {
    try {
      const parsed = JSON.parse(saved);
      state.students = parsed.students || DEFAULT_STUDENTS;
      state.rooms = parsed.rooms || DEFAULT_ROOMS;
      state.complaints = parsed.complaints || DEFAULT_COMPLAINTS;
      state.leaves = parsed.leaves || DEFAULT_LEAVES;
      state.notices = parsed.notices || DEFAULT_NOTICES;
    } catch (e) {
      console.error("Error loading state from localStorage, falling back to defaults", e);
      resetToDefaultState();
    }
  } else {
    resetToDefaultState();
  }

  // Restore session if previously saved
  const savedSession = sessionStorage.getItem("ajmvps_user_session");
  if (savedSession) {
    try {
      state.currentUser = JSON.parse(savedSession);
    } catch (e) {
      state.currentUser = null;
    }
  }
}

function resetToDefaultState() {
  state.students = JSON.parse(JSON.stringify(DEFAULT_STUDENTS));
  state.rooms = JSON.parse(JSON.stringify(DEFAULT_ROOMS));
  state.complaints = JSON.parse(JSON.stringify(DEFAULT_COMPLAINTS));
  state.leaves = JSON.parse(JSON.stringify(DEFAULT_LEAVES));
  state.notices = JSON.parse(JSON.stringify(DEFAULT_NOTICES));
  saveState();
}

function saveState() {
  const payload = {
    students: state.students,
    rooms: state.rooms,
    complaints: state.complaints,
    leaves: state.leaves,
    notices: state.notices
  };
  localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
}

// ==========================================================================
// 3. ROUTING & VIEW NAVIGATION
// ==========================================================================

function navigateTo(viewName) {
  // Update view visibility
  document.querySelectorAll(".view-section").forEach(sec => sec.classList.remove("active"));
  const target = document.getElementById("view-" + viewName);
  if (target) {
    target.classList.add("active");
  }

  // Update navbar buttons active state
  document.querySelectorAll(".nav-btn").forEach(btn => btn.classList.remove("active"));
  const navBtn = document.querySelector(`.nav-btn[data-nav="${viewName}"]`);
  if (navBtn) {
    navBtn.classList.add("active");
  }

  // Render view-specific data
  if (viewName === "home") {
    renderHomeView();
  } else if (viewName === "student-dashboard") {
    if (!state.currentUser || state.currentUser.role !== "student") {
      showToast("Please enter your Room Number to login as a student.", "info");
      navigateTo("student-login");
      return;
    }
    renderStudentDashboard();
  } else if (viewName === "admin-dashboard") {
    if (!state.currentUser || state.currentUser.role !== "admin") {
      showToast("Admin credentials required to view all data.", "info");
      navigateTo("admin-login");
      return;
    }
    renderAdminDashboard();
  }

  // Scroll to top
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function updateNavSessionBadge() {
  const badge = document.getElementById("userSessionBadge");
  const navAvatar = document.getElementById("navAvatar");
  const navUserName = document.getElementById("navUserName");
  const navUserRole = document.getElementById("navUserRole");
  const navStudentBtn = document.getElementById("navStudentBtn");
  const navAdminBtn = document.getElementById("navAdminBtn");

  if (state.currentUser) {
    badge.classList.remove("hidden");
    if (state.currentUser.role === "student") {
      const stu = state.currentUser.data;
      navAvatar.textContent = stu.name.split(" ").map(n => n[0]).join("").slice(0, 2);
      navUserName.textContent = stu.name;
      navUserRole.textContent = `Room ${stu.roomNumber}`;
      navStudentBtn.textContent = "My Portal (Room " + stu.roomNumber + ")";
    } else {
      navAvatar.textContent = "CW";
      navUserName.textContent = "Chief Warden";
      navUserRole.textContent = "Hostel Admin";
      navAdminBtn.textContent = "Admin Control";
    }
  } else {
    badge.classList.add("hidden");
    navStudentBtn.innerHTML = `
      <svg class="icon" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Student Login
    `;
    navAdminBtn.innerHTML = `
      <svg class="icon" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="11" r="3"/></svg>
      Admin Login
    `;
  }
}

function logoutUser() {
  const role = state.currentUser ? state.currentUser.role : "";
  state.currentUser = null;
  sessionStorage.removeItem("ajmvps_user_session");
  updateNavSessionBadge();
  showToast("Successfully logged out.", "info");
  navigateTo("home");
}

// ==========================================================================
// 4. STUDENT AUTHENTICATION (ASKS ROOM NUMBER)
// ==========================================================================

function handleStudentLogin(event) {
  event.preventDefault();
  const roomInput = document.getElementById("studentRoomNumber").value.trim();
  const passInput = document.getElementById("studentPassword").value.trim();

  if (!roomInput) {
    showToast("Please enter your hostel Room Number.", "error");
    document.getElementById("studentRoomNumber").focus();
    return;
  }

  if (!passInput) {
    showToast("Please enter your student Roll No or password.", "error");
    document.getElementById("studentPassword").focus();
    return;
  }

  // Find matching student by Room Number
  // Allows login if:
  // 1) roomNumber matches AND password matches (pass123)
  // 2) OR roomNumber matches AND student Roll No matches
  // 3) OR roomNumber matches AND password matches student ID
  const matchingStudents = state.students.filter(
    s => s.roomNumber.toLowerCase() === roomInput.toLowerCase()
  );

  if (matchingStudents.length === 0) {
    showToast(`No student currently registered in Room "${roomInput}". Please verify your room number.`, "error");
    return;
  }

  // Find exact student match in this room
  let student = matchingStudents.find(
    s => s.password === passInput || 
         s.rollNo.toLowerCase() === passInput.toLowerCase() ||
         passInput === "pass123" ||
         passInput === "12345"
  );

  // If there's only 1 student in that room and password is demo or matches room, accept it
  if (!student && matchingStudents.length === 1 && (passInput === "pass123" || passInput === roomInput)) {
    student = matchingStudents[0];
  }

  // If multiple students in room (e.g. 101 has Bed A & Bed B) and passInput matches one of their names or roll numbers
  if (!student) {
    student = matchingStudents.find(s => s.name.toLowerCase().includes(passInput.toLowerCase()));
  }

  if (!student) {
    // If password didn't match, show clear hint
    const names = matchingStudents.map(s => `${s.name} (${s.rollNo})`).join(", ");
    showToast(`Room ${roomInput} residents found: ${names}. Password incorrect. Try Roll No or "pass123".`, "error");
    return;
  }

  // Successful student login
  state.currentUser = {
    role: "student",
    data: student
  };
  sessionStorage.setItem("ajmvps_user_session", JSON.stringify(state.currentUser));
  updateNavSessionBadge();
  showToast(`Welcome, ${student.name}! Logged in to Room ${student.roomNumber}.`, "success");
  navigateTo("student-dashboard");
}

function fillStudentDemo(room, roll) {
  document.getElementById("studentRoomNumber").value = room;
  document.getElementById("studentPassword").value = roll;
  showToast(`Pre-filled Demo Resident: Room ${room} (${roll})`, "info");
}

// ==========================================================================
// 5. ADMIN AUTHENTICATION
// ==========================================================================

function handleAdminLogin(event) {
  event.preventDefault();
  const username = document.getElementById("adminUsername").value.trim();
  const pass = document.getElementById("adminPassword").value.trim();

  if (!username || !pass) {
    showToast("Please provide both admin username and password.", "error");
    return;
  }

  if ((username.toLowerCase() === "admin" || username.toLowerCase() === "warden@ajmvps.edu") && pass === "admin123") {
    state.currentUser = {
      role: "admin",
      data: {
        username: "admin",
        title: "Chief Warden",
        institution: "अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज"
      }
    };
    sessionStorage.setItem("ajmvps_user_session", JSON.stringify(state.currentUser));
    updateNavSessionBadge();
    showToast("Warden authenticated successfully! Loading all data...", "success");
    navigateTo("admin-dashboard");
  } else {
    showToast("Invalid admin credentials. Use demo: admin / admin123", "error");
  }
}

function fillAdminDemo() {
  document.getElementById("adminUsername").value = "admin";
  document.getElementById("adminPassword").value = "admin123";
  handleAdminLogin(new Event("submit"));
}

function togglePassVisibility(inputId, btn) {
  const input = document.getElementById(inputId);
  if (input.type === "password") {
    input.type = "text";
    btn.textContent = "🙈";
  } else {
    input.type = "password";
    btn.textContent = "👁️";
  }
}

// ==========================================================================
// 6. HOME VIEW RENDERING
// ==========================================================================

function renderHomeView() {
  // Update live statistics
  const totalStudents = state.students.length;
  const totalRooms = state.rooms.length;
  const totalCapacity = state.rooms.reduce((acc, r) => acc + r.capacity, 0);
  const occupancyPct = totalCapacity > 0 ? Math.round((totalStudents / totalCapacity) * 100) : 0;

  const elStudents = document.getElementById("homeTotalStudents");
  const elRooms = document.getElementById("homeTotalRooms");
  const elOccupancy = document.getElementById("homeOccupancy");

  if (elStudents) elStudents.textContent = totalStudents;
  if (elRooms) elRooms.textContent = totalRooms;
  if (elOccupancy) elOccupancy.textContent = `${occupancyPct}%`;

  // Render notice ticker
  const ticker = document.getElementById("homeNoticeTicker");
  if (ticker && state.notices.length > 0) {
    const latest = state.notices[0];
    ticker.innerHTML = `<strong>[${latest.category}] ${latest.title}</strong> — ${latest.body.slice(0, 110)}... <span style="color:var(--primary); font-weight:700;">(${latest.date})</span>`;
  }
}

// ==========================================================================
// 7. STUDENT DASHBOARD RENDERING
// ==========================================================================

function renderStudentDashboard() {
  if (!state.currentUser || state.currentUser.role !== "student") return;

  // Always refresh student data from master array
  const currentStu = state.students.find(s => s.id === state.currentUser.data.id) || state.currentUser.data;
  state.currentUser.data = currentStu;

  // Profile Header
  document.getElementById("sProfileAvatar").textContent = currentStu.name.split(" ").map(n => n[0]).join("").slice(0, 2);
  document.getElementById("sProfileName").textContent = currentStu.name;
  document.getElementById("sProfileRoll").textContent = currentStu.rollNo;
  document.getElementById("sProfileCourse").textContent = currentStu.course;
  document.getElementById("sProfileJoinDate").textContent = currentStu.joinDate;
  document.getElementById("sProfileBlock").textContent = currentStu.block;

  // Highlighted Room Badge
  document.getElementById("sProfileRoom").textContent = currentStu.roomNumber;
  document.getElementById("sProfileBed").textContent = currentStu.bed;

  // Detail tab values
  document.getElementById("sDetailRoomNum").textContent = `Room ${currentStu.roomNumber}`;
  document.getElementById("sDetailBlock").textContent = currentStu.block;
  document.getElementById("sDetailFloor").textContent = currentStu.floor;

  const roomObj = state.rooms.find(r => r.roomNumber === currentStu.roomNumber);
  if (roomObj) {
    document.getElementById("sDetailType").textContent = `${roomObj.type} (${roomObj.capacity} Beds)`;
    document.getElementById("sDetailAC").textContent = roomObj.type.includes("AC") ? "Enabled (Split AC)" : "Non-AC (Double Ceiling Fans)";
  }

  // Roommates in this room
  renderStudentRoommates(currentStu.roomNumber, currentStu.id);

  // Fee Tab
  renderStudentFees(currentStu);

  // Complaints Tab
  renderStudentComplaints(currentStu.id, currentStu.roomNumber);

  // Leaves Tab
  renderStudentLeaves(currentStu.id);

  // Notices Tab
  renderStudentNotices();
}

function switchStudentTab(tabName) {
  document.querySelectorAll("#view-student-dashboard .dash-tab").forEach(tab => tab.classList.remove("active"));
  document.querySelectorAll("#view-student-dashboard .tab-pane").forEach(pane => pane.classList.remove("active"));

  const targetTab = document.querySelector(`#view-student-dashboard .dash-tab[data-tab="${tabName}"]`);
  const targetPane = document.getElementById("tab-" + tabName);

  if (targetTab) targetTab.classList.add("active");
  if (targetPane) targetPane.classList.add("active");
}

function renderStudentRoommates(roomNumber, currentStudentId) {
  document.getElementById("sRoommatesTitle").textContent = roomNumber;
  const roommates = state.students.filter(s => s.roomNumber === roomNumber);
  const container = document.getElementById("sRoommatesList");
  document.getElementById("sRoommatesCount").textContent = `${roommates.length} Resident(s)`;

  if (roommates.length === 0) {
    container.innerHTML = `<div class="sub-text">No other residents in this room yet.</div>`;
    return;
  }

  container.innerHTML = roommates.map(rm => {
    const isMe = rm.id === currentStudentId;
    const initials = rm.name.split(" ").map(n => n[0]).join("").slice(0, 2);
    return `
      <div class="roommate-card ${isMe ? 'my-card' : ''}">
        <div class="rm-profile">
          <div class="rm-avatar" style="${isMe ? 'background:var(--saffron);' : ''}">${initials}</div>
          <div class="rm-info">
            <strong>${rm.name} ${isMe ? '<span class="badge badge-primary">You</span>' : ''}</strong>
            <span>${rm.course} • Roll: ${rm.rollNo} • 📞 ${rm.phone}</span>
          </div>
        </div>
        <div class="rm-bed-pill">${rm.bed}</div>
      </div>
    `;
  }).join("");
}

function renderStudentFees(student) {
  document.getElementById("sFeeTotal").textContent = `₹${student.feeTotal.toLocaleString('en-IN')}`;
  document.getElementById("sFeePaid").textContent = `₹${student.feePaid.toLocaleString('en-IN')}`;
  const balance = student.feeTotal - student.feePaid;
  document.getElementById("sFeeBalance").textContent = `₹${balance.toLocaleString('en-IN')}`;

  const badge = document.getElementById("sFeeStatusBadge");
  if (balance <= 0) {
    badge.className = "badge badge-success";
    badge.textContent = "Fully Paid";
  } else {
    badge.className = "badge badge-danger";
    badge.textContent = `Pending Due (₹${balance.toLocaleString('en-IN')})`;
  }

  // Populate mock fee installments
  const table = document.getElementById("sFeeHistoryTable");
  table.innerHTML = `
    <tr>
      <td>${student.joinDate}</td>
      <td>Hostel Admission &amp; Caution Deposit</td>
      <td><code>RCPT-${student.roomNumber}-01</code></td>
      <td>₹20,000</td>
      <td><span class="badge badge-success">Completed</span></td>
    </tr>
    ${student.feePaid > 20000 ? `
    <tr>
      <td>15 Oct 2024</td>
      <td>1st Semester Mess &amp; Maintenance Fee</td>
      <td><code>RCPT-${student.roomNumber}-02</code></td>
      <td>₹${(student.feePaid - 20000).toLocaleString('en-IN')}</td>
      <td><span class="badge badge-success">Completed</span></td>
    </tr>` : ''}
    ${balance > 0 ? `
    <tr style="background:#fff1f2;">
      <td>Due by 10th Dec</td>
      <td>2nd Semester Hostel &amp; Mess Due</td>
      <td><em>Pending</em></td>
      <td class="text-danger font-bold">₹${balance.toLocaleString('en-IN')}</td>
      <td><span class="badge badge-danger">Unpaid</span></td>
    </tr>` : ''}
  `;
}

function openPaymentModal() {
  if (!state.currentUser || state.currentUser.role !== "student") return;
  const stu = state.currentUser.data;
  const balance = stu.feeTotal - stu.feePaid;

  if (balance <= 0) {
    showToast("All fees are already fully paid! No outstanding dues.", "success");
    return;
  }

  document.getElementById("payStudentName").textContent = stu.name;
  document.getElementById("payStudentRoom").textContent = stu.roomNumber;
  document.getElementById("payDueAmount").textContent = `₹${balance.toLocaleString('en-IN')}`;
  document.getElementById("payAmountInput").value = balance;
  document.getElementById("payAmountInput").max = balance;

  openModal("modalPayment");
}

function handleProcessPayment(event) {
  event.preventDefault();
  const stu = state.currentUser.data;
  const payAmt = parseInt(document.getElementById("payAmountInput").value, 10);

  if (isNaN(payAmt) || payAmt <= 0) {
    showToast("Please enter a valid payment amount.", "error");
    return;
  }

  // Update student fee in state
  stu.feePaid += payAmt;
  if (stu.feePaid >= stu.feeTotal) {
    stu.feePaid = stu.feeTotal;
    stu.feeStatus = "Paid";
  }

  // Save changes
  saveState();
  closeModal("modalPayment");
  renderStudentFees(stu);
  showToast(`Payment of ₹${payAmt.toLocaleString('en-IN')} processed successfully! Official receipt generated.`, "success");
}

function printFeeReceipt() {
  const stu = state.currentUser.data;
  window.print();
}

function renderStudentComplaints(studentId, roomNumber) {
  document.getElementById("sComplaintRoomNum").textContent = roomNumber;
  const complaints = state.complaints.filter(c => c.studentId === studentId || c.roomNumber === roomNumber);
  const container = document.getElementById("sComplaintsList");
  document.getElementById("sComplaintCount").textContent = `${complaints.length} Ticket(s)`;

  if (complaints.length === 0) {
    container.innerHTML = `<div class="sub-text">No maintenance complaints raised yet. You can submit one using the form on the left.</div>`;
    return;
  }

  container.innerHTML = complaints.map(c => {
    let badgeClass = "badge-warning";
    if (c.status === "Resolved") badgeClass = "badge-success";
    if (c.status === "In Progress") badgeClass = "badge-info";

    return `
      <div class="ticket-item">
        <div class="ticket-header">
          <span class="ticket-id">#${c.id} • Room ${c.roomNumber}</span>
          <span class="badge ${badgeClass}">${c.status}</span>
        </div>
        <h4>${c.title}</h4>
        <p>${c.description}</p>
        ${c.remarks ? `<div style="font-size:0.8rem; color:var(--primary); margin-top:0.35rem;"><strong>Warden Remark:</strong> ${c.remarks}</div>` : ''}
        <div class="ticket-meta">
          <span>Category: <strong>${c.category}</strong> (${c.priority})</span>
          <span>${c.date}</span>
        </div>
      </div>
    `;
  }).join("");
}

function handleStudentComplaint(event) {
  event.preventDefault();
  const stu = state.currentUser.data;
  const category = document.getElementById("complaintCategory").value;
  const priority = document.getElementById("complaintPriority").value;
  const title = document.getElementById("complaintTitle").value.trim();
  const desc = document.getElementById("complaintDesc").value.trim();

  const newTicket = {
    id: `TCK-${Math.floor(1000 + Math.random() * 9000)}`,
    studentId: stu.id,
    studentName: stu.name,
    roomNumber: stu.roomNumber,
    category: category,
    title: title,
    description: desc,
    priority: priority,
    date: new Date().toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }),
    status: "Pending",
    remarks: "Ticket received. Warden will assign maintenance technician shortly."
  };

  state.complaints.unshift(newTicket);
  saveState();

  // Reset form and re-render
  document.getElementById("studentComplaintForm").reset();
  renderStudentComplaints(stu.id, stu.roomNumber);
  showToast("Complaint submitted successfully! Warden will review your ticket.", "success");
}

function renderStudentLeaves(studentId) {
  const leaves = state.leaves.filter(l => l.studentId === studentId);
  const container = document.getElementById("sLeaveList");
  document.getElementById("sLeaveCount").textContent = `${leaves.length} Pass(es)`;

  if (leaves.length === 0) {
    container.innerHTML = `<div class="sub-text">No leave or outing applications filed yet.</div>`;
    return;
  }

  container.innerHTML = leaves.map(l => {
    let badgeClass = "badge-warning";
    if (l.status === "Approved") badgeClass = "badge-success";
    if (l.status === "Rejected") badgeClass = "badge-danger";

    return `
      <div class="ticket-item">
        <div class="ticket-header">
          <span class="ticket-id">Pass #${l.id} • Room ${l.roomNumber}</span>
          <span class="badge ${badgeClass}">${l.status}</span>
        </div>
        <h4>${l.type}: ${l.destination}</h4>
        <p><strong>Reason:</strong> ${l.reason}</p>
        <p style="font-size:0.8rem; color:var(--text-muted); margin-top:0.25rem;">
          Departure: ${new Date(l.from).toLocaleString()} &rarr; Return: ${new Date(l.to).toLocaleString()}
        </p>
        <div class="ticket-meta">
          <span>Guardian Contact: ${l.parentPhone}</span>
          ${l.status === "Approved" ? `
            <button type="button" class="gatepass-badge-btn" onclick="openGatePassModal('${l.id}')">
              📱 View Gate Pass QR
            </button>` : `<span>Filed: ${l.date}</span>`}
        </div>
      </div>
    `;
  }).join("");
}

function handleStudentLeave(event) {
  event.preventDefault();
  const stu = state.currentUser.data;
  const leaveType = document.getElementById("leaveType").value;
  const from = document.getElementById("leaveFrom").value;
  const to = document.getElementById("leaveTo").value;
  const dest = document.getElementById("leaveDestination").value.trim();
  const reason = document.getElementById("leaveReason").value.trim();

  const newPass = {
    id: `PASS-${Math.floor(200 + Math.random() * 800)}`,
    studentId: stu.id,
    studentName: stu.name,
    roomNumber: stu.roomNumber,
    type: leaveType,
    from: from,
    to: to,
    destination: dest,
    reason: reason,
    parentPhone: stu.parentPhone,
    status: "Pending",
    date: new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })
  };

  state.leaves.unshift(newPass);
  saveState();

  document.getElementById("studentLeaveForm").reset();
  renderStudentLeaves(stu.id);
  showToast("Leave application submitted! Awaiting warden approval.", "success");
}

function openGatePassModal(passId) {
  const pass = state.leaves.find(l => l.id === passId);
  if (!pass) return;

  const content = document.getElementById("gatePassModalContent");
  content.innerHTML = `
    <div class="gatepass-ticket-view">
      <div class="pass-header">
        <img src="assets/logo.png" alt="AJMVPS Logo">
        <h4>अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज</h4>
        <p style="font-size:0.82rem; font-weight:700; color:var(--primary);">OFFICIAL STUDENT HOSTEL GATE CLEARANCE</p>
        <div class="badge badge-success mt-2" style="font-size:0.85rem;">STATUS: APPROVED BY WARDEN</div>
      </div>

      <div class="detail-list mt-3">
        <div class="detail-row">
          <span class="d-label">Pass Reference:</span>
          <span class="d-val strong-val">${pass.id}</span>
        </div>
        <div class="detail-row">
          <span class="d-label">Resident Student:</span>
          <span class="d-val">${pass.studentName}</span>
        </div>
        <div class="detail-row">
          <span class="d-label">Hostel Room No:</span>
          <span class="d-val strong-val">Room ${pass.roomNumber}</span>
        </div>
        <div class="detail-row">
          <span class="d-label">Leave Nature:</span>
          <span class="d-val">${pass.type}</span>
        </div>
        <div class="detail-row">
          <span class="d-label">Approved Destination:</span>
          <span class="d-val">${pass.destination}</span>
        </div>
        <div class="detail-row">
          <span class="d-label">Out Time:</span>
          <span class="d-val">${new Date(pass.from).toLocaleString()}</span>
        </div>
        <div class="detail-row">
          <span class="d-label">Return Deadline:</span>
          <span class="d-val">${new Date(pass.to).toLocaleString()}</span>
        </div>
        <div class="detail-row">
          <span class="d-label">Verified Guardian Phone:</span>
          <span class="d-val">${pass.parentPhone}</span>
        </div>
      </div>

      <div class="pass-qr-sim">
        <div class="qr-code-box">
          <div style="text-align:center;">
            <div>■■■ ■■■ ■■■</div>
            <div>■ ${pass.id} ■</div>
            <div>■ RM-${pass.roomNumber} ■</div>
            <div>■■■ ■■■ ■■■</div>
          </div>
        </div>
        <small style="color:var(--text-muted); font-size:0.75rem;">Show this QR code at Security Gate 1 &amp; Gate 2 upon entry/exit.</small>
      </div>
    </div>
  `;

  openModal("modalGatePass");
}

function renderStudentNotices() {
  const container = document.getElementById("sNoticesFeed");
  if (state.notices.length === 0) {
    container.innerHTML = `<div class="sub-text">No active notices at this moment.</div>`;
    return;
  }

  container.innerHTML = state.notices.map(n => {
    let badgeClass = "badge-primary";
    if (n.priority === "High Alert") badgeClass = "badge-danger";
    if (n.priority === "Important") badgeClass = "badge-warning";

    return `
      <div class="ticket-item">
        <div class="ticket-header">
          <span class="badge ${badgeClass}">${n.priority}</span>
          <span class="ticket-id">${n.date}</span>
        </div>
        <h4>${n.title}</h4>
        <p>${n.body}</p>
        <div class="ticket-meta">
          <span>Category: <strong>${n.category}</strong></span>
          <span>Issued by: Chief Warden Office</span>
        </div>
      </div>
    `;
  }).join("");
}

// ==========================================================================
// 8. ADMIN DASHBOARD - SHOW ALL DATA & CONTROL
// ==========================================================================

function renderAdminDashboard() {
  // Current Date display
  const dateEl = document.getElementById("adminCurrentDate");
  if (dateEl) {
    dateEl.textContent = new Date().toLocaleDateString('en-IN', {
      weekday: 'short', day: 'numeric', month: 'short', year: 'numeric'
    });
  }

  // Populate Room Filter Dropdown in Table toolbar
  const roomSelect = document.getElementById("filterRoomSelect");
  if (roomSelect) {
    const currentVal = roomSelect.value;
    const uniqueRooms = [...new Set(state.rooms.map(r => r.roomNumber))].sort();
    roomSelect.innerHTML = `<option value="">All Rooms</option>` + 
      uniqueRooms.map(r => `<option value="${r}">Room ${r}</option>`).join("");
    roomSelect.value = currentVal;
  }

  // 1. Calculate and update KPI Cards
  updateAdminKPIs();

  // 2. Render Master Student Data Table ("Show All Data")
  renderAdminStudentsTable();

  // 3. Render Room Allocation Grid
  renderAdminRoomGrid();

  // 4. Render Complaints
  renderAdminComplaints();

  // 5. Render Leaves
  renderAdminLeaves();

  // 6. Render Fee Defaulters
  renderAdminFeeDefaulters();

  // 7. Render Active Notices
  renderAdminNotices();
}

function updateAdminKPIs() {
  const totalStudents = state.students.length;
  const boysCount = state.students.filter(s => s.gender === "Male").length;
  const girlsCount = state.students.filter(s => s.gender === "Female").length;

  const totalBeds = state.rooms.reduce((acc, r) => acc + r.capacity, 0);
  const occupiedBeds = totalStudents;
  const vacantBeds = Math.max(0, totalBeds - occupiedBeds);

  const pendingComplaints = state.complaints.filter(c => c.status === "Pending" || c.status === "In Progress").length;
  const pendingLeaves = state.leaves.filter(l => l.status === "Pending").length;

  const totalFeesExpected = state.students.reduce((acc, s) => acc + s.feeTotal, 0);
  const totalFeesCollected = state.students.reduce((acc, s) => acc + s.feePaid, 0);
  const totalFeesDue = totalFeesExpected - totalFeesCollected;

  document.getElementById("kpiTotalStudents").textContent = totalStudents;
  document.getElementById("kpiMaleFemaleRatio").textContent = `${boysCount} Boys • ${girlsCount} Girls`;

  document.getElementById("kpiOccupiedBeds").textContent = occupiedBeds;
  document.getElementById("kpiTotalBeds").textContent = totalBeds;
  document.getElementById("kpiVacantBeds").textContent = vacantBeds;

  document.getElementById("kpiPendingComplaints").textContent = pendingComplaints;
  document.getElementById("kpiPendingLeaves").textContent = pendingLeaves;

  document.getElementById("kpiTotalCollected").textContent = `₹${(totalFeesCollected / 100000).toFixed(1)} Lakh`;
  document.getElementById("kpiPendingDues").textContent = `₹${(totalFeesDue / 1000).toFixed(0)}K Outstanding`;

  // Update Tab Badges
  document.getElementById("tabCountStudents").textContent = totalStudents;
  document.getElementById("tabCountRooms").textContent = state.rooms.length;
  document.getElementById("tabCountComplaints").textContent = pendingComplaints;
  document.getElementById("tabCountLeaves").textContent = pendingLeaves;
}

function switchAdminTab(tabName) {
  document.querySelectorAll("#view-admin-dashboard .dash-tab").forEach(tab => tab.classList.remove("active"));
  document.querySelectorAll("#view-admin-dashboard .tab-pane").forEach(pane => pane.classList.remove("active"));

  const targetTab = document.querySelector(`#view-admin-dashboard .dash-tab[data-tab="${tabName}"]`);
  const targetPane = document.getElementById("tab-" + tabName);

  if (targetTab) targetTab.classList.add("active");
  if (targetPane) targetPane.classList.add("active");
}

// ==========================================================================
// 9. SHOW ALL STUDENTS DATA TABLE (SEARCH, FILTER, SORT)
// ==========================================================================

function handleAdminSearch() {
  const query = document.getElementById("adminSearchInput").value.trim().toLowerCase();
  state.filters.search = query;

  const btnClear = document.getElementById("btnClearSearch");
  if (query.length > 0) {
    btnClear.classList.remove("hidden");
  } else {
    btnClear.classList.add("hidden");
  }

  renderAdminStudentsTable();
}

function clearAdminSearch() {
  document.getElementById("adminSearchInput").value = "";
  state.filters.search = "";
  document.getElementById("btnClearSearch").classList.add("hidden");
  renderAdminStudentsTable();
}

function applyAdminFilters() {
  state.filters.room = document.getElementById("filterRoomSelect").value;
  state.filters.block = document.getElementById("filterBlockSelect").value;
  state.filters.feeStatus = document.getElementById("filterFeeSelect").value;
  renderAdminStudentsTable();
}

function resetAdminFilters() {
  document.getElementById("filterRoomSelect").value = "";
  document.getElementById("filterBlockSelect").value = "";
  document.getElementById("filterFeeSelect").value = "";
  clearAdminSearch();
  state.filters = { room: "", block: "", feeStatus: "", search: "" };
  renderAdminStudentsTable();
}

function sortStudentsBy(key) {
  if (state.currentSort.key === key) {
    state.currentSort.asc = !state.currentSort.asc;
  } else {
    state.currentSort.key = key;
    state.currentSort.asc = true;
  }
  renderAdminStudentsTable();
}

function renderAdminStudentsTable() {
  const tbody = document.getElementById("adminStudentsTableBody");
  if (!tbody) return;

  // Filter list
  let filtered = state.students.filter(stu => {
    // Search query matches name, roll, room, or phone
    if (state.filters.search) {
      const q = state.filters.search;
      const match = stu.name.toLowerCase().includes(q) ||
                    stu.rollNo.toLowerCase().includes(q) ||
                    stu.roomNumber.toLowerCase().includes(q) ||
                    stu.phone.toLowerCase().includes(q) ||
                    stu.course.toLowerCase().includes(q);
      if (!match) return false;
    }

    // Filter by Room
    if (state.filters.room && stu.roomNumber !== state.filters.room) {
      return false;
    }

    // Filter by Block
    if (state.filters.block && stu.block !== state.filters.block) {
      return false;
    }

    // Filter by Fee Status
    if (state.filters.feeStatus && stu.feeStatus !== state.filters.feeStatus) {
      return false;
    }

    return true;
  });

  // Sort list
  filtered.sort((a, b) => {
    let valA = a[state.currentSort.key];
    let valB = b[state.currentSort.key];

    if (typeof valA === "string") valA = valA.toLowerCase();
    if (typeof valB === "string") valB = valB.toLowerCase();

    if (valA < valB) return state.currentSort.asc ? -1 : 1;
    if (valA > valB) return state.currentSort.asc ? 1 : -1;
    return 0;
  });

  document.getElementById("showingStudentsCount").textContent = filtered.length;

  if (filtered.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="12" style="text-align:center; padding:2.5rem 1rem; color:var(--text-muted);">
          <div style="font-size:1.5rem; margin-bottom:0.5rem;">🔍</div>
          <strong>No student records found matching the current search or filters.</strong>
          <p style="font-size:0.82rem; margin-top:0.25rem;">Try clearing the search query or selecting "All Rooms".</p>
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = filtered.map(stu => {
    const initials = stu.name.split(" ").map(n => n[0]).join("").slice(0, 2);
    const balance = stu.feeTotal - stu.feePaid;
    const isPaid = stu.feeStatus === "Paid" || balance <= 0;

    return `
      <tr id="stu-row-${stu.id}">
        <td>
          <div class="stu-avatar-td">${initials}</div>
        </td>
        <td><strong>${stu.rollNo}</strong></td>
        <td class="stu-name-cell">
          <strong>${stu.name}</strong>
          <small>${stu.gender} • Joined ${stu.joinDate}</small>
        </td>
        <td class="highlighted-col">
          <span class="room-badge-table" title="Assigned Hostel Room">
            🚪 ${stu.roomNumber}
          </span>
        </td>
        <td><span class="badge badge-secondary">${stu.bed}</span></td>
        <td><small>${stu.block}</small></td>
        <td>${stu.course}</td>
        <td><a href="tel:${stu.phone}" style="color:var(--text-main); text-decoration:none;">${stu.phone}</a></td>
        <td><a href="tel:${stu.parentPhone}" style="color:var(--text-muted); text-decoration:none;">${stu.parentPhone}</a></td>
        <td class="${balance > 0 ? 'text-danger font-bold' : 'text-success'}">
          ₹${balance.toLocaleString('en-IN')}
        </td>
        <td>
          <span class="badge ${isPaid ? 'badge-success' : 'badge-danger'}">
            ${isPaid ? 'Paid' : 'Pending'}
          </span>
        </td>
        <td class="text-right">
          <div class="table-actions">
            <button type="button" class="btn-icon-action" onclick="viewStudentDossier('${stu.id}')" title="View Full Dossier">
              👁️ View
            </button>
            <button type="button" class="btn-icon-action" onclick="openEditStudentModal('${stu.id}')" title="Edit Student">
              ✏️ Edit
            </button>
            <button type="button" class="btn-icon-action btn-delete" onclick="deleteStudent('${stu.id}')" title="Discharge Student">
              🗑️
            </button>
          </div>
        </td>
      </tr>
    `;
  }).join("");
}

// ==========================================================================
// 10. ROOM OCCUPANCY MATRIX & MAP
// ==========================================================================

function filterRoomGrid(floor) {
  document.querySelectorAll(".floor-btn").forEach(btn => btn.classList.remove("active"));
  const activeBtn = document.querySelector(`.floor-btn[data-floor="${floor}"]`);
  if (activeBtn) activeBtn.classList.add("active");

  renderAdminRoomGrid(floor);
}

function renderAdminRoomGrid(filterFloor = "all") {
  const container = document.getElementById("adminRoomsGrid");
  if (!container) return;

  let roomsToRender = state.rooms;
  if (filterFloor !== "all") {
    roomsToRender = state.rooms.filter(r => r.floor.includes(filterFloor));
  }

  container.innerHTML = roomsToRender.map(room => {
    // Find all students currently occupying this room
    const occupants = state.students.filter(s => s.roomNumber === room.roomNumber);
    const occupiedCount = occupants.length;
    const isFull = occupiedCount >= room.capacity;
    const isEmpty = occupiedCount === 0;

    let cardClass = "partial";
    let pillClass = "pill-partial";
    let pillText = `${occupiedCount} / ${room.capacity} Beds Occupied`;

    if (isFull) {
      cardClass = "full";
      pillClass = "pill-full";
      pillText = `Full (${occupiedCount}/${room.capacity})`;
    } else if (isEmpty) {
      cardClass = "empty";
      pillClass = "pill-empty";
      pillText = `Vacant (0/${room.capacity})`;
    }

    return `
      <div class="room-box-card ${cardClass}" onclick="filterTableByRoom('${room.roomNumber}')" style="cursor:pointer;" title="Click to view all students in Room ${room.roomNumber}">
        <div class="room-box-header">
          <span class="room-title">🚪 Room ${room.roomNumber}</span>
          <span class="room-occupancy-pill ${pillClass}">${pillText}</span>
        </div>
        <div style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.5rem;">
          ${room.block} • ${room.type}
        </div>

        <div class="room-residents-chips">
          ${occupants.map(o => `
            <div class="resident-chip">
              <span><strong>${o.bed}:</strong> ${o.name}</span>
              <span style="font-size:0.72rem; color:var(--text-muted);">${o.rollNo}</span>
            </div>
          `).join("")}

          ${Array.from({ length: Math.max(0, room.capacity - occupiedCount) }).map((_, idx) => `
            <div class="vacant-slot-chip">
              <span>Bed ${String.fromCharCode(65 + occupiedCount + idx)} (Vacant)</span>
              <span>+ Allocate</span>
            </div>
          `).join("")}
        </div>

        <div style="font-size:0.72rem; color:var(--primary); font-weight:700; text-align:right;">
          Click to Show All Data &rarr;
        </div>
      </div>
    `;
  }).join("");
}

function filterTableByRoom(roomNumber) {
  switchAdminTab("a-students");
  document.getElementById("filterRoomSelect").value = roomNumber;
  applyAdminFilters();
  showToast(`Showing all students in Room ${roomNumber}`, "info");
}

// ==========================================================================
// 11. COMPLAINTS MANAGEMENT (ADMIN)
// ==========================================================================

function renderAdminComplaints() {
  const tbody = document.getElementById("adminComplaintsTableBody");
  if (!tbody) return;

  const filterStatus = document.getElementById("adminComplaintStatusFilter").value;
  let list = state.complaints;
  if (filterStatus) {
    list = list.filter(c => c.status === filterStatus);
  }

  if (list.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; padding:1.5rem; color:var(--text-muted);">No maintenance tickets found.</td></tr>`;
    return;
  }

  tbody.innerHTML = list.map(c => {
    let badgeClass = "badge-warning";
    if (c.status === "Resolved") badgeClass = "badge-success";
    if (c.status === "In Progress") badgeClass = "badge-info";

    return `
      <tr>
        <td><strong>#${c.id}</strong></td>
        <td><span class="room-badge-table">🚪 ${c.roomNumber}</span></td>
        <td><strong>${c.studentName}</strong></td>
        <td>${c.category}</td>
        <td>
          <strong>${c.title}</strong>
          <div style="font-size:0.78rem; color:var(--text-muted);">${c.description}</div>
        </td>
        <td><span class="badge ${c.priority === 'Emergency' ? 'badge-danger' : 'badge-secondary'}">${c.priority}</span></td>
        <td><small>${c.date}</small></td>
        <td><span class="badge ${badgeClass}">${c.status}</span></td>
        <td>
          <select class="form-control-sm" onchange="updateComplaintStatus('${c.id}', this.value)">
            <option value="Pending" ${c.status === 'Pending' ? 'selected' : ''}>Pending</option>
            <option value="In Progress" ${c.status === 'In Progress' ? 'selected' : ''}>In Progress</option>
            <option value="Resolved" ${c.status === 'Resolved' ? 'selected' : ''}>Resolved</option>
          </select>
        </td>
      </tr>
    `;
  }).join("");
}

function updateComplaintStatus(ticketId, newStatus) {
  const ticket = state.complaints.find(c => c.id === ticketId);
  if (!ticket) return;

  ticket.status = newStatus;
  if (newStatus === "Resolved") {
    ticket.remarks = "Resolved and verified by Hostel Warden on " + new Date().toLocaleDateString();
  }
  saveState();
  updateAdminKPIs();
  renderAdminComplaints();
  showToast(`Ticket #${ticketId} status updated to "${newStatus}".`, "success");
}

// ==========================================================================
// 12. LEAVE APPROVALS (ADMIN)
// ==========================================================================

function renderAdminLeaves() {
  const tbody = document.getElementById("adminLeavesTableBody");
  if (!tbody) return;

  if (state.leaves.length === 0) {
    tbody.innerHTML = `<tr><td colspan="10" style="text-align:center; padding:1.5rem; color:var(--text-muted);">No leave requests submitted.</td></tr>`;
    return;
  }

  tbody.innerHTML = state.leaves.map(l => {
    let badgeClass = "badge-warning";
    if (l.status === "Approved") badgeClass = "badge-success";
    if (l.status === "Rejected") badgeClass = "badge-danger";

    return `
      <tr>
        <td><strong>${l.id}</strong></td>
        <td><span class="room-badge-table">🚪 ${l.roomNumber}</span></td>
        <td><strong>${l.studentName}</strong></td>
        <td><span class="badge badge-primary">${l.type}</span></td>
        <td><small>${new Date(l.from).toLocaleString()}</small></td>
        <td><small>${new Date(l.to).toLocaleString()}</small></td>
        <td>
          <strong>${l.destination}</strong>
          <div style="font-size:0.78rem; color:var(--text-muted);">${l.reason}</div>
        </td>
        <td><a href="tel:${l.parentPhone}">${l.parentPhone}</a></td>
        <td><span class="badge ${badgeClass}">${l.status}</span></td>
        <td>
          <div class="table-actions">
            ${l.status === 'Pending' ? `
              <button type="button" class="btn btn-success btn-sm" onclick="decideLeave('${l.id}', 'Approved')">Approve</button>
              <button type="button" class="btn btn-outline btn-sm text-danger" onclick="decideLeave('${l.id}', 'Rejected')">Reject</button>
            ` : `
              <small class="text-muted">Decided (${l.status})</small>
            `}
          </div>
        </td>
      </tr>
    `;
  }).join("");
}

function decideLeave(passId, decision) {
  const pass = state.leaves.find(l => l.id === passId);
  if (!pass) return;

  pass.status = decision;
  saveState();
  updateAdminKPIs();
  renderAdminLeaves();
  showToast(`Gate Pass #${passId} has been ${decision}!`, "success");
}

// ==========================================================================
// 13. FEE DEFAULTERS LIST (ADMIN)
// ==========================================================================

function renderAdminFeeDefaulters() {
  const tbody = document.getElementById("adminFeeDefaultersBody");
  if (!tbody) return;

  const defaulters = state.students.filter(s => (s.feeTotal - s.feePaid) > 0);

  if (defaulters.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; padding:1.5rem; color:var(--success); font-weight:700;">All students have cleared their hostel fees! Zero defaulters.</td></tr>`;
    return;
  }

  tbody.innerHTML = defaulters.map(s => {
    const due = s.feeTotal - s.feePaid;
    return `
      <tr>
        <td><strong>${s.rollNo}</strong></td>
        <td><strong>${s.name}</strong></td>
        <td><span class="room-badge-table">🚪 ${s.roomNumber}</span></td>
        <td>${s.block}</td>
        <td>₹${s.feeTotal.toLocaleString('en-IN')}</td>
        <td class="text-success">₹${s.feePaid.toLocaleString('en-IN')}</td>
        <td class="text-danger font-bold">₹${due.toLocaleString('en-IN')}</td>
        <td><a href="tel:${s.parentPhone}">${s.parentPhone}</a></td>
        <td>
          <button type="button" class="btn btn-primary btn-sm" onclick="markStudentFeePaid('${s.id}')">
            Mark Full Paid
          </button>
        </td>
      </tr>
    `;
  }).join("");
}

function markStudentFeePaid(studentId) {
  const stu = state.students.find(s => s.id === studentId);
  if (!stu) return;

  stu.feePaid = stu.feeTotal;
  stu.feeStatus = "Paid";
  saveState();
  updateAdminKPIs();
  renderAdminStudentsTable();
  renderAdminFeeDefaulters();
  showToast(`Fee cleared for ${stu.name} (Room ${stu.roomNumber}).`, "success");
}

function printDefaultersList() {
  window.print();
}

// ==========================================================================
// 14. NOTICE BROADCAST (ADMIN)
// ==========================================================================

function renderAdminNotices() {
  const container = document.getElementById("adminNoticesList");
  document.getElementById("adminActiveNoticesCount").textContent = `${state.notices.length} Active`;

  if (state.notices.length === 0) {
    container.innerHTML = `<div class="sub-text">No published notices.</div>`;
    return;
  }

  container.innerHTML = state.notices.map(n => `
    <div class="notice-admin-item">
      <button type="button" class="btn-delete-notice" onclick="deleteNotice(${n.id})" title="Delete Notice">✕</button>
      <div class="badge-row">
        <span class="badge badge-primary">${n.category}</span>
        <span class="badge ${n.priority === 'High Alert' ? 'badge-danger' : 'badge-secondary'}">${n.priority}</span>
        <small style="color:var(--text-muted); margin-left:auto;">${n.date}</small>
      </div>
      <h4>${n.title}</h4>
      <p>${n.body}</p>
    </div>
  `).join("");
}

function handleAdminPostNotice(event) {
  event.preventDefault();
  const title = document.getElementById("noticeTitle").value.trim();
  const category = document.getElementById("noticeCategory").value;
  const priority = document.getElementById("noticePriority").value;
  const body = document.getElementById("noticeBody").value.trim();

  const newNotice = {
    id: Date.now(),
    title: title,
    category: category,
    priority: priority,
    date: new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }),
    body: body
  };

  state.notices.unshift(newNotice);
  saveState();

  document.getElementById("adminPostNoticeForm").reset();
  renderAdminNotices();
  renderHomeView();
  showToast("Notice broadcasted to all residents successfully!", "success");
}

function deleteNotice(noticeId) {
  state.notices = state.notices.filter(n => n.id !== noticeId);
  saveState();
  renderAdminNotices();
  renderHomeView();
  showToast("Notice deleted.", "info");
}

// ==========================================================================
// 15. STUDENT ADMISSION (ADD NEW STUDENT)
// ==========================================================================

function openAddStudentModal() {
  openModal("modalAddStudent");
}

function handleFormAddStudent(event) {
  event.preventDefault();

  const name = document.getElementById("newStuName").value.trim();
  const roll = document.getElementById("newStuRoll").value.trim();
  const room = document.getElementById("newStuRoom").value.trim();
  const bed = document.getElementById("newStuBed").value;
  const block = document.getElementById("newStuBlock").value;
  const course = document.getElementById("newStuCourse").value.trim();
  const gender = document.getElementById("newStuGender").value;
  const phone = document.getElementById("newStuPhone").value.trim();
  const parentPhone = document.getElementById("newStuParentPhone").value.trim();
  const feePaid = parseInt(document.getElementById("newStuFeePaid").value, 10) || 0;
  const feeTotal = parseInt(document.getElementById("newStuFeeTotal").value, 10) || 45000;

  // Check if roll already exists
  if (state.students.some(s => s.rollNo.toLowerCase() === roll.toLowerCase())) {
    showToast(`Roll number "${roll}" already exists. Please use a unique ID.`, "error");
    return;
  }

  // Ensure room exists in rooms list or add it
  let existingRoom = state.rooms.find(r => r.roomNumber === room);
  if (!existingRoom) {
    existingRoom = {
      roomNumber: room,
      block: block,
      floor: room.startsWith("1") ? "1st Floor" : (room.startsWith("2") ? "2nd Floor" : "3rd Floor"),
      capacity: 3,
      type: "Triple Sharing Non-AC",
      status: "Partial"
    };
    state.rooms.push(existingRoom);
  }

  // Check if bed already taken in that room
  const bedTaken = state.students.some(s => s.roomNumber === room && s.bed === bed);
  if (bedTaken) {
    showToast(`In Room ${room}, ${bed} is already occupied! Please choose a different bed or room.`, "error");
    return;
  }

  const newStudent = {
    id: roll,
    name: name,
    rollNo: roll,
    password: "pass123",
    roomNumber: room,
    bed: bed,
    block: block,
    floor: existingRoom.floor,
    course: course,
    gender: gender,
    phone: phone,
    parentPhone: parentPhone,
    joinDate: new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }),
    feeTotal: feeTotal,
    feePaid: feePaid,
    feeStatus: feePaid >= feeTotal ? "Paid" : "Pending",
    bloodGroup: "O+",
    address: "Ahmednagar",
    guardianName: "Parent"
  };

  state.students.push(newStudent);
  saveState();

  closeModal("modalAddStudent");
  document.getElementById("formAddStudent").reset();

  updateAdminKPIs();
  renderAdminStudentsTable();
  renderAdminRoomGrid();
  showToast(`Student ${name} successfully admitted to Room ${room} (${bed})!`, "success");
}

// ==========================================================================
// 16. EDIT STUDENT
// ==========================================================================

function openEditStudentModal(studentId) {
  const stu = state.students.find(s => s.id === studentId);
  if (!stu) return;

  document.getElementById("editStuId").value = stu.id;
  document.getElementById("editStuName").value = stu.name;
  document.getElementById("editStuRoll").value = stu.rollNo;
  document.getElementById("editStuRoom").value = stu.roomNumber;
  document.getElementById("editStuBed").value = stu.bed;
  document.getElementById("editStuBlock").value = stu.block;
  document.getElementById("editStuCourse").value = stu.course;
  document.getElementById("editStuPhone").value = stu.phone;
  document.getElementById("editStuParentPhone").value = stu.parentPhone;
  document.getElementById("editStuFeePaid").value = stu.feePaid;
  document.getElementById("editStuFeeTotal").value = stu.feeTotal;
  document.getElementById("editStuFeeStatus").value = stu.feeStatus;

  openModal("modalEditStudent");
}

function handleFormEditStudent(event) {
  event.preventDefault();
  const stuId = document.getElementById("editStuId").value;
  const stu = state.students.find(s => s.id === stuId);
  if (!stu) return;

  stu.name = document.getElementById("editStuName").value.trim();
  stu.roomNumber = document.getElementById("editStuRoom").value.trim();
  stu.bed = document.getElementById("editStuBed").value;
  stu.block = document.getElementById("editStuBlock").value;
  stu.course = document.getElementById("editStuCourse").value.trim();
  stu.phone = document.getElementById("editStuPhone").value.trim();
  stu.parentPhone = document.getElementById("editStuParentPhone").value.trim();
  stu.feePaid = parseInt(document.getElementById("editStuFeePaid").value, 10);
  stu.feeTotal = parseInt(document.getElementById("editStuFeeTotal").value, 10);
  stu.feeStatus = document.getElementById("editStuFeeStatus").value;

  saveState();
  closeModal("modalEditStudent");
  updateAdminKPIs();
  renderAdminStudentsTable();
  renderAdminRoomGrid();
  showToast(`Resident record for ${stu.name} updated.`, "success");
}

function deleteStudent(studentId) {
  const stu = state.students.find(s => s.id === studentId);
  if (!stu) return;

  const confirmMsg = `Are you sure you want to discharge and remove resident ${stu.name} from Room ${stu.roomNumber}? This will free their bed.`;
  if (confirm(confirmMsg)) {
    state.students = state.students.filter(s => s.id !== studentId);
    saveState();
    updateAdminKPIs();
    renderAdminStudentsTable();
    renderAdminRoomGrid();
    showToast(`Resident ${stu.name} discharged. Bed ${stu.bed} in Room ${stu.roomNumber} is now vacant.`, "info");
  }
}

// ==========================================================================
// 17. VIEW FULL STUDENT DOSSIER MODAL
// ==========================================================================

function viewStudentDossier(studentId) {
  const stu = state.students.find(s => s.id === studentId);
  if (!stu) return;

  const initials = stu.name.split(" ").map(n => n[0]).join("").slice(0, 2);
  const balance = stu.feeTotal - stu.feePaid;

  const body = document.getElementById("viewStudentDossierBody");
  body.innerHTML = `
    <div class="dossier-hero">
      <div class="dossier-avatar">${initials}</div>
      <div>
        <h3 style="font-size:1.35rem; font-weight:800; color:var(--text-main);">${stu.name}</h3>
        <p style="font-size:0.85rem; color:var(--text-muted);">
          Roll No: <strong>${stu.rollNo}</strong> • Course: <strong>${stu.course}</strong>
        </p>
        <div class="badge-row mt-2">
          <span class="room-badge-table" style="font-size:0.95rem;">🚪 Assigned Room: <strong>${stu.roomNumber}</strong> (${stu.bed})</span>
          <span class="badge ${balance <= 0 ? 'badge-success' : 'badge-danger'}">
            Fee: ${balance <= 0 ? 'Fully Paid' : 'Due ₹' + balance.toLocaleString('en-IN')}
          </span>
        </div>
      </div>
    </div>

    <div class="dossier-grid">
      <div class="dossier-section">
        <h4>📋 Residency &amp; Room Details</h4>
        <div class="detail-list">
          <div class="detail-row"><span class="d-label">Room Number:</span><span class="d-val strong-val">Room ${stu.roomNumber}</span></div>
          <div class="detail-row"><span class="d-label">Bed Allocation:</span><span class="d-val">${stu.bed}</span></div>
          <div class="detail-row"><span class="d-label">Hostel Wing:</span><span class="d-val">${stu.block}</span></div>
          <div class="detail-row"><span class="d-label">Floor:</span><span class="d-val">${stu.floor}</span></div>
          <div class="detail-row"><span class="d-label">Admission Date:</span><span class="d-val">${stu.joinDate}</span></div>
          <div class="detail-row"><span class="d-label">Resident Status:</span><span class="d-val text-success">Active Enrolled</span></div>
        </div>
      </div>

      <div class="dossier-section">
        <h4>📞 Personal &amp; Guardian Contacts</h4>
        <div class="detail-list">
          <div class="detail-row"><span class="d-label">Student Mobile:</span><span class="d-val">${stu.phone}</span></div>
          <div class="detail-row"><span class="d-label">Parent / Guardian:</span><span class="d-val">${stu.guardianName || 'Guardian'}</span></div>
          <div class="detail-row"><span class="d-label">Parent Mobile:</span><span class="d-val">${stu.parentPhone}</span></div>
          <div class="detail-row"><span class="d-label">Native Address:</span><span class="d-val">${stu.address || 'Ahmednagar'}</span></div>
          <div class="detail-row"><span class="d-label">Blood Group:</span><span class="d-val">${stu.bloodGroup || 'O+'}</span></div>
        </div>
      </div>
    </div>

    <div class="dossier-section mt-4">
      <h4>💳 Financial &amp; Fee Status</h4>
      <div class="fee-summary-box">
        <div class="fee-stat"><span class="fee-lbl">Total Annual Fee</span><span class="fee-amt">₹${stu.feeTotal.toLocaleString('en-IN')}</span></div>
        <div class="fee-stat"><span class="fee-lbl">Amount Paid</span><span class="fee-amt text-success">₹${stu.feePaid.toLocaleString('en-IN')}</span></div>
        <div class="fee-stat"><span class="fee-lbl">Outstanding</span><span class="fee-amt text-danger">₹${balance.toLocaleString('en-IN')}</span></div>
      </div>
    </div>
  `;

  openModal("modalViewStudent");
}

function printSingleStudentDossier() {
  window.print();
}

// ==========================================================================
// 18. EXPORT CSV & MASTER PRINT REPORTS
// ==========================================================================

function exportStudentsCSV() {
  const headers = ["Roll No", "Full Name", "Room Number", "Bed", "Hostel Wing", "Course", "Student Mobile", "Guardian Mobile", "Fee Total", "Fee Paid", "Balance Due", "Fee Status", "Admission Date"];
  
  const rows = state.students.map(s => [
    `"${s.rollNo}"`,
    `"${s.name}"`,
    `"${s.roomNumber}"`,
    `"${s.bed}"`,
    `"${s.block}"`,
    `"${s.course}"`,
    `"${s.phone}"`,
    `"${s.parentPhone}"`,
    s.feeTotal,
    s.feePaid,
    s.feeTotal - s.feePaid,
    `"${s.feeStatus}"`,
    `"${s.joinDate}"`
  ]);

  const csvContent = "data:text/csv;charset=utf-8," + [headers.join(","), ...rows.map(e => e.join(","))].join("\n");
  const encodedUri = encodeURI(csvContent);
  const link = document.createElement("a");
  link.setAttribute("href", encodedUri);
  link.setAttribute("download", `AJMVPS_Hostel_All_Students_${new Date().toISOString().slice(0, 10)}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);

  showToast("CSV file containing all student records exported successfully!", "success");
}

function printAdminReport() {
  window.print();
}

// ==========================================================================
// 19. MODALS SYSTEM (<dialog>)
// ==========================================================================

function openModal(modalId) {
  const dialog = document.getElementById(modalId);
  if (dialog && typeof dialog.showModal === "function") {
    dialog.showModal();
  }
}

function closeModal(modalId) {
  const dialog = document.getElementById(modalId);
  if (dialog && typeof dialog.close === "function") {
    dialog.close();
  }
}

// Close dialog when clicking on the backdrop
document.addEventListener("click", (e) => {
  if (e.target.tagName === "DIALOG") {
    e.target.close();
  }
});

// ==========================================================================
// 20. TOAST NOTIFICATIONS
// ==========================================================================

function showToast(message, type = "info") {
  const container = document.getElementById("toastContainer");
  if (!container) return;

  const toast = document.createElement("div");
  toast.className = `toast toast-${type}`;

  let icon = "ℹ️";
  if (type === "success") icon = "✅";
  if (type === "error") icon = "⚠️";

  toast.innerHTML = `
    <span style="font-size:1.1rem;">${icon}</span>
    <span class="toast-message">${message}</span>
  `;

  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = "0";
    toast.style.transform = "translateX(100%)";
    toast.style.transition = "all 0.3s ease";
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}

// ==========================================================================
// 21. APP BOOTSTRAP
// ==========================================================================

document.addEventListener("DOMContentLoaded", () => {
  loadState();
  updateNavSessionBadge();

  // If user session exists, route to their portal
  if (state.currentUser) {
    if (state.currentUser.role === "student") {
      navigateTo("student-dashboard");
    } else {
      navigateTo("admin-dashboard");
    }
  } else {
    navigateTo("home");
  }
});
