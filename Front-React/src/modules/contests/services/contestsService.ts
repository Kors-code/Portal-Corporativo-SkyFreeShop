import api from "../../../api/axios";

export type Metric = "usd" | "units";
export type TrackMode = "race" | "top" | "target";
export type TrackPeriod = "contest" | "monthly";
export type FilterType = "product_code" | "brand" | "provider";

export type RankingRow = {
  seller_id: number;
  name: string;
  usd: number;
  units: number;
  value: number;
  excluded: boolean;
  reached_at: string | null;
  position: number | null;
  in_prize_zone: boolean;
  missing: number | null;
  is_me: boolean;
};

export type Pace = {
  missing: number;
  days_left: number;
  needed_per_day: number;
  current_per_day: number;
  met: boolean;
};

export type TrackProgress = {
  id: number;
  name: string;
  metric: Metric;
  target_metric: Metric;
  mode: TrackMode;
  pdvs: string[];
  winner_count: number | null;
  advisor_target: number | null;
  period: TrackPeriod;
  period_label: string | null;
  from: string;
  to: string;
  as_of: string | null;
  target: number | null;
  total: number;
  target_met: boolean;
  pace: Pace | null;
  ranking: RankingRow[];
  breakdown: { label: string; value: number; target: number | null }[];
  previous: { label: string; total: number; target: number | null; target_met: boolean } | null;
};

export type ContestProgress = {
  id: number;
  name: string;
  sponsor: string | null;
  section_title: string | null;
  headline: string | null;
  tagline: string | null;
  rules: string[];
  prize: string | null;
  notes: string | null;
  warning: string | null;
  starts_on: string;
  ends_on: string;
  status: "upcoming" | "active" | "finished";
  days_left: number;
  days_to_start: number;
  cutoff: string | null;
  excluded_label: string;
  has_filters: boolean;
  push: { title: string | null; subtitle: string | null; notes: string | null; rates: { label: string; value: string }[] } | null;
  tracks: TrackProgress[];
};

export type ContestTrackInput = {
  name: string;
  pdvs: string[];
  metric: Metric;
  target_metric: Metric;
  mode: TrackMode;
  winner_count: number | null;
  advisor_target: number | null;
  store_target: number | null;
  period: TrackPeriod;
  monthly_targets: Record<string, number | null>;
  show_breakdown: boolean;
};

export type ContestFilterInput = { type: FilterType; value: string; label: string | null; target: number | null };
export type ContestPushRateInput = { label: string; value: string };

export type ContestInput = {
  name: string;
  sponsor: string | null;
  section_title: string | null;
  headline: string | null;
  tagline: string | null;
  rules: string | null;
  prize: string | null;
  notes: string | null;
  warning: string | null;
  push_title: string | null;
  push_subtitle: string | null;
  push_notes: string | null;
  starts_on: string;
  ends_on: string;
  is_active: boolean;
  sort_order: number;
  excluded_seller_ids: number[];
  excluded_label: string | null;
  tracks: ContestTrackInput[];
  filters: ContestFilterInput[];
  push_rates: ContestPushRateInput[];
};

export type ContestRecord = Omit<ContestInput, "tracks" | "filters" | "push_rates"> & {
  id: number;
  tracks: (ContestTrackInput & { id: number })[];
  filters: (ContestFilterInput & { id: number })[];
  push_rates: (ContestPushRateInput & { id: number })[];
};

export type ContestOptions = {
  pdvs: string[];
  pdv_labels: Record<string, string>;
  sellers: { id: number; name: string; code: string }[];
};

export async function getContests() {
  const { data } = await api.get<{ data: ContestProgress[]; cutoff: string | null; me_seller_id: number | null }>("/contests");
  return data;
}

export async function getAdminContests() {
  const { data } = await api.get<{ data: ContestRecord[] }>("/contests/admin");
  return data.data;
}

export async function getContestOptions() {
  const { data } = await api.get<ContestOptions>("/contests/admin/options");
  return data;
}

export async function previewContestProducts(filters: ContestFilterInput[]) {
  const { data } = await api.post<{ count: number; items: { product_code: string; description: string; brand: string; provider_name: string }[] }>(
    "/contests/admin/products-preview",
    { filters: filters.filter((f) => f.value.trim() !== "").map(({ type, value }) => ({ type, value })) },
  );
  return data;
}

export async function previewContest(id: number) {
  const { data } = await api.get<{ data: ContestProgress }>(`/contests/admin/${id}/preview`);
  return data.data;
}

export async function saveContest(input: ContestInput, id?: number) {
  const { data } = id ? await api.put(`/contests/admin/${id}`, input) : await api.post("/contests/admin", input);
  return data.data as ContestRecord;
}

export async function setContestStatus(id: number, isActive: boolean) {
  await api.patch(`/contests/admin/${id}/status`, { is_active: isActive });
}

export async function deleteContest(id: number) {
  await api.delete(`/contests/admin/${id}`);
}

/** Mensaje legible de un error de la API (incluye el primer error de validacion). */
export function apiErrorMessage(err: unknown, fallback: string) {
  const data = (err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })?.response?.data;
  const first = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined;
  return first || data?.message || fallback;
}
