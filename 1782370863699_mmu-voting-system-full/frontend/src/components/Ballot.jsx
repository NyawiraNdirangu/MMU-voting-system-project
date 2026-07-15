// frontend/src/components/Ballot.jsx
// Renders only the positions visible to the logged-in student
// (Section 1.3 Access Control: faculty + year of study + university-wide),
// collects one selection per position, then submits all votes together
// re-confirmed by the OTP (single-use, consumed server-side on submit).

import { useEffect, useState } from "react";
import { api } from "../services/api";

export default function Ballot({ token, student, onVoted }) {
  const [positions, setPositions] = useState([]);
  const [alreadyVoted, setAlreadyVoted] = useState([]);
  const [selections, setSelections] = useState({});
  const [confirmOtp, setConfirmOtp] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    api.getBallot(token)
      .then((data) => {
        setPositions(data.positions);
        setAlreadyVoted(data.already_voted_position_ids);
      })
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, [token]);

  function selectCandidate(positionId, candidateId) {
    setSelections((prev) => ({ ...prev, [positionId]: candidateId }));
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setError("");

    const votes = Object.entries(selections).map(([position_id, candidate_id]) => ({
      position_id: Number(position_id),
      candidate_id: Number(candidate_id),
    }));

    if (votes.length === 0) {
      setError("Select at least one candidate before submitting.");
      return;
    }

    setSubmitting(true);
    try {
      const result = await api.castBallot(token, votes, confirmOtp);
      onVoted(result.receipts);
    } catch (err) {
      setError(err.message);
    } finally {
      setSubmitting(false);
    }
  }

  if (loading) return <p>Loading your ballot…</p>;

  const votablePositions = positions.filter((p) => !alreadyVoted.includes(p.id));

  return (
    <div className="ballot-card">
      <h2>Welcome, {student.full_name}</h2>
      <p className="subtitle">{student.faculty} · Year {student.year_of_study}</p>

      {votablePositions.length === 0 ? (
        <p>You have already voted for every position available to you. Thank you!</p>
      ) : (
        <form onSubmit={handleSubmit}>
          {votablePositions.map((position) => (
            <fieldset key={position.id} className="position-block">
              <legend>{position.title}</legend>
              {position.candidates.map((candidate) => (
                <label key={candidate.id} className="candidate-option">
                  <input
                    type="radio"
                    name={`position-${position.id}`}
                    checked={selections[position.id] === candidate.id}
                    onChange={() => selectCandidate(position.id, candidate.id)}
                  />
                  {candidate.full_name}
                  {candidate.manifesto && <span className="manifesto"> — {candidate.manifesto}</span>}
                </label>
              ))}
            </fieldset>
          ))}

          <label>Re-enter your OTP to confirm and submit</label>
          <input
            type="text"
            inputMode="numeric"
            maxLength={6}
            value={confirmOtp}
            onChange={(e) => setConfirmOtp(e.target.value)}
            required
          />

          {error && <p className="error-text">{error}</p>}

          <button type="submit" disabled={submitting}>
            {submitting ? "Submitting…" : "Cast My Vote"}
          </button>
        </form>
      )}
    </div>
  );
}
