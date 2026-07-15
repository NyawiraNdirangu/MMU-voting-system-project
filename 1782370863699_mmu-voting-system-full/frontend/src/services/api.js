// frontend/src/services/api.js
// Thin wrapper around the Laravel API (routes/api.php).
// Base URL comes from an environment variable so the same build can
// point at localhost during development and the cloud-hosted backend
// in production (Section 2.4.3 Low-Cost Interoperability Design).

const BASE_URL = process.env.REACT_APP_API_BASE_URL || "http://localhost:8000/api";

async function request(path, options = {}) {
  const res = await fetch(`${BASE_URL}${path}`, {
    headers: { "Content-Type": "application/json", ...(options.headers || {}) },
    ...options,
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const error = new Error(data.message || "Request failed");
    error.status = res.status;
    error.data = data;
    throw error;
  }
  return data;
}

export const api = {
  checkRegNumber: (reg_number) =>
    request("/auth/check-reg-number", { method: "POST", body: JSON.stringify({ reg_number }) }),

  verifyOtp: (reg_number, otp) =>
    request("/auth/verify-otp", { method: "POST", body: JSON.stringify({ reg_number, otp }) }),

  getBallot: (token) =>
    request("/ballot", { headers: { Authorization: `Bearer ${token}` } }),

  castBallot: (token, votes, otp) =>
    request("/ballot/cast", {
      method: "POST",
      headers: { Authorization: `Bearer ${token}` },
      body: JSON.stringify({ votes, otp }),
    }),

  verifyReceipt: (receipt_code) =>
    request("/receipts/verify", { method: "POST", body: JSON.stringify({ receipt_code }) }),

  adminTurnout: () => request("/admin/turnout"),
  adminResults: () => request("/admin/results"),
};
