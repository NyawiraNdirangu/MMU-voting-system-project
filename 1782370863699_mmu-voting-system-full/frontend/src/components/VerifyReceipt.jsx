// frontend/src/components/VerifyReceipt.jsx
// Public, no-auth page implementing the "Voter-Verifiable Audit Trail"
// (Section 2.4.4): any student can enter a receipt code to confirm
// their vote was recorded, without revealing the candidate they chose.

import { useState } from "react";
import { api } from "../services/api";

export default function VerifyReceipt() {
  const [code, setCode] = useState("");
  const [result, setResult] = useState(null);
  const [error, setError] = useState("");

  async function handleCheck(e) {
    e.preventDefault();
    setError("");
    setResult(null);
    try {
      const data = await api.verifyReceipt(code.trim());
      setResult(data);
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <div className="verify-card">
      <h2>Verify Your Vote</h2>
      <form onSubmit={handleCheck}>
        <input
          type="text"
          placeholder="e.g. AB12-CD34-EF56"
          value={code}
          onChange={(e) => setCode(e.target.value)}
          required
        />
        <button type="submit">Check</button>
      </form>

      {error && <p className="error-text">{error}</p>}

      {result && (
        <div className="verify-result">
          <p>Position: <strong>{result.position}</strong></p>
          <p>Recorded at: <strong>{new Date(result.recorded_at).toLocaleString()}</strong></p>
          <p>Status: <strong>{result.is_valid ? "Valid ✅" : "Flagged ⚠️"}</strong></p>
        </div>
      )}
    </div>
  );
}
