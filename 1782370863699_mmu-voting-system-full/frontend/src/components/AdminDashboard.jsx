// frontend/src/components/AdminDashboard.jsx
// Implements the "Administration dashboard (for monitoring election
// progress and managing voters)" module from Section 3.3.3.
// In production this would sit behind a separate admin login guard.

import { useEffect, useState } from "react";
import { api } from "../services/api";

export default function AdminDashboard() {
  const [turnout, setTurnout] = useState(null);
  const [results, setResults] = useState(null);
  const [resultsError, setResultsError] = useState("");

  useEffect(() => {
    api.adminTurnout().then(setTurnout).catch(() => {});
  }, []);

  async function fetchResults() {
    setResultsError("");
    try {
      const data = await api.adminResults();
      setResults(data.results);
    } catch (err) {
      setResultsError(err.message);
    }
  }

  return (
    <div className="admin-dashboard">
      <h2>Election Board Dashboard</h2>

      {turnout && (
        <div className="turnout-block">
          <p>Eligible students: <strong>{turnout.total_eligible}</strong></p>
          <p>Voted so far: <strong>{turnout.total_voted}</strong></p>
          <p>Turnout: <strong>{turnout.turnout_percent}%</strong></p>
        </div>
      )}

      <button onClick={fetchResults}>Fetch Results (available after 18:00 hrs)</button>
      {resultsError && <p className="error-text">{resultsError}</p>}

      {results && (
        <table className="results-table">
          <thead>
            <tr><th>Position</th><th>Total Votes</th><th>Breakdown (candidate_id: count)</th></tr>
          </thead>
          <tbody>
            {results.map((r) => (
              <tr key={r.position}>
                <td>{r.position}</td>
                <td>{r.total_votes}</td>
                <td>{JSON.stringify(r.results)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </div>
  );
}
