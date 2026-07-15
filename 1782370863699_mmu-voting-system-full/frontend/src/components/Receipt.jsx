// frontend/src/components/Receipt.jsx
// Shown immediately after a successful vote. Implements Section 1.3
// "Audit and Verification — students will receive a receipt code to
// confirm their vote was recorded and counted correctly."

export default function Receipt({ receipts }) {
  return (
    <div className="receipt-card">
      <h2>Your vote has been recorded ✅</h2>
      <p className="subtitle">
        Save these receipt codes. You can use each one later on the public
        verification page to confirm your vote was recorded — without
        revealing who you voted for.
      </p>
      <ul className="receipt-list">
        {receipts.map((r) => (
          <li key={r.receipt_code}>
            <strong>{r.receipt_code}</strong>
          </li>
        ))}
      </ul>
    </div>
  );
}
