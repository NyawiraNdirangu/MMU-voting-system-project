// frontend/src/App.jsx
// Top-level router for the four student/board-facing views:
// Login -> Ballot -> Receipt, plus standalone Verify and Admin views.

import { useState } from "react";
import Login from "./components/Login";
import Ballot from "./components/Ballot";
import Receipt from "./components/Receipt";
import VerifyReceipt from "./components/VerifyReceipt";
import AdminDashboard from "./components/AdminDashboard";
import "./styles.css";

export default function App() {
  const [view, setView] = useState("login"); // login | ballot | receipt | verify | admin
  const [token, setToken] = useState(null);
  const [student, setStudent] = useState(null);
  const [receipts, setReceipts] = useState([]);

  function handleAuthenticated(votingToken, studentInfo) {
    setToken(votingToken);
    setStudent(studentInfo);
    setView("ballot");
  }

  function handleVoted(newReceipts) {
    setReceipts(newReceipts);
    setView("receipt");
  }

  return (
    <div className="app-shell">
      <nav className="top-nav">
        <span className="brand">MMU Direct Voting System</span>
        <div className="nav-links">
          <button onClick={() => setView("verify")}>Verify My Vote</button>
          <button onClick={() => setView("admin")}>Election Board</button>
        </div>
      </nav>

      <main>
        {view === "login" && <Login onAuthenticated={handleAuthenticated} />}
        {view === "ballot" && token && (
          <Ballot token={token} student={student} onVoted={handleVoted} />
        )}
        {view === "receipt" && <Receipt receipts={receipts} />}
        {view === "verify" && <VerifyReceipt />}
        {view === "admin" && <AdminDashboard />}
      </main>
    </div>
  );
}
