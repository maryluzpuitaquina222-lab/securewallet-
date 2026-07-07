// src/api/transfers.js
import apiClient from './client';

export function createTransfer({ destinatario, monto, descripcion }) {
  const idempotencyKey = crypto.randomUUID();
  return apiClient
    .post(
      '/transfers',
      { destinatario, monto, descripcion },
      { headers: { 'Idempotency-Key': idempotencyKey } }
    )
    .then((res) => res.data);
}

export function confirmTransfer(uuid, totpCode) {
  return apiClient
    .post(`/transfers/${uuid}/confirm`, totpCode ? { totp_code: totpCode } : {})
    .then((res) => res.data);
}