// frontend/src/components/Login.jsx
// Two-step login UI matching the two-factor flow in Section 2.4.2:
// Step 1 — registration number ("something the student knows")
// Step 2 — OTP from email/printed slip ("something the student has")

import { useState } from "react";
import { api } from "../services/api";

export default function Login({ onAuthenticated }) {
  const [step, setStep] = useState(1);
  const [regNumber, setRegNumber] = useState("");
  const [otp, setOtp] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  async function handleRegSubmit(e) {
    e.preventDefault();
    setError("");
    setLoading(true);
    try {
      await api.checkRegNumber(regNumber);
      setStep(2);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  async function handleOtpSubmit(e) {
    e.preventDefault();
    setError("");
    setLoading(true);
    try {
      const result = await api.verifyOtp(regNumber, otp);
      onAuthenticated(result.voting_session_token, result.student);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="login-card">
      <h2>MMU Direct Voting System</h2>
      <p className="subtitle">Step {step} of 2 — {step === 1 ? "Registration Number" : "One-Time Voting Code"}</p>

      {step === 1 && (
        <form onSubmit={handleRegSubmit}>
          <label>Registration Number</label>
          <input
            type="text"
            placeholder="e.g. BUS-242-077/2022"
            value={regNumber}
            onChange={(e) => setRegNumber(e.target.value)}
            required
          />
          <button type="submit" disabled={loading}>{loading ? "Checking..." : "Continue"}</button>
        </form>
      )}

      {step === 2 && (
        <form onSubmit={handleOtpSubmit}>
          <label>OTP (from your MMU email / printed slip)</label>
          <input
            type="text"
            inputMode="numeric"
            maxLength={6}
            placeholder="6-digit code"
            value={otp}
            onChange={(e) => setOtp(e.target.value)}
            required
          />
          <button type="submit" disabled={loading}>{loading ? "Verifying..." : "Verify & Continue"}</button>
        </form>
      )}

      {error && <p className="error-text">{error}</p>}
    </div>
  );
}
