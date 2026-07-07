import apiClient from './client';

export function getProfile() {
  return apiClient.get('/me').then((res) => res.data.user);
}