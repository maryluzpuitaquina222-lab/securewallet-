// src/api/mfa.js
import apiClient from './client';

export function enableMfa() {
  return apiClient.post('/auth/mfa/enable').then((res) => res.data);
}

export function confirmMfa(totpCode) {
  return apiClient.post('/auth/mfa/confirm', { totp_code: totpCode }).then((res) => res.data);
}