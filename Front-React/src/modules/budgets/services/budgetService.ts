import api from '../../../api/axios';
import type { Budget } from '../types';

export async function getBudgets(): Promise<Budget[]> {
  const res = await api.get('/budget/administration/budgets');
  return res.data;
}

export async function getActiveBudget() {
  const res = await api.get('/budget/administration/active');
  return res.data;
}

export async function createBudget(payload: Partial<Budget>) {
  const res = await api.post('/budget/administration/budgets', payload);
  return res.data;
}

export async function updateBudget(id: number, payload: Partial<Budget>) {
  const res = await api.put(`/budget/administration/budgets/${id}`, payload);
  return res.data;
}

export async function deleteBudget(id: number) {
  return api.delete(`/budget/administration/budgets/${id}`);
}
export const closeBudget = async (id: number) => {
  const { data } = await api.post(`/budget/administration/budgets/${id}/close`);
  return data;
};