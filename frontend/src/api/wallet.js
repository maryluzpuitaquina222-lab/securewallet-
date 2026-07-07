// src/api/wallet.js
import apiClient from './client';

export function getWallet() {
  return apiClient.get('/wallet').then((res) => res.data);
}

export function topup(amount) {
  return apiClient.post('/wallet/topup', { amount }).then((res) => res.data);
}