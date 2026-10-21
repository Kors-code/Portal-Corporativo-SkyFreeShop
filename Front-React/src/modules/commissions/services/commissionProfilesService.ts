import api from "../../../api/axios";

export type CommissionProfileRule = {
  id?: number;
  rule_type: "custom" | "provider" | "category" | "brand" | "sku" | "provider_category" | "provider_brand";
  provider_name?: string | null;
  brand?: string | null;
  category_id?: number | null;
  category_code?: string | null;
  product_code?: string | null;
  participation_pct?: number;
  target_amount_usd?: number | null;
  target_turns?: number | null;
  commission_percentage: number;
  commission_percentage100?: number;
  commission_percentage120?: number;
};

export type CommissionProfileUser = {
  assignment_id?: number;
  user_id: number;
  name?: string | null;
  email?: string | null;
  codigo_vendedor?: string | null;
};

export type CommissionProfile = {
  id: number;
  family_id?: number | null;
  family_status?: "active" | "inactive" | "deleted";
  is_inherited?: boolean;
  budget_id?: number | null;
  name: string;
  profile_type: string;
  commission_mode: "fixed";
  category_role_id?: number | null;
  commission_percentage: number;
  commission_percentage100?: number;
  commission_percentage120?: number;
  minimum_fulfillment_pct?: number | null;
  target_amount_usd?: number | null;
  is_active: boolean;
  valid_from?: string | null;
  valid_to?: string | null;
  note?: string | null;
  rules: CommissionProfileRule[];
  users: CommissionProfileUser[];
};

export type CommissionProfilePayload = Omit<CommissionProfile, "id" | "users"> & {
  user_ids: number[];
};

export type CommissionProfileOptions = {
  providers: string[];
  brands: string[];
  products: Array<{
    code: string;
    description?: string | null;
    brand?: string | null;
    sku_mia?: string | null;
    upc?: string | null;
    upc2?: string | null;
    upc3?: string | null;
  }>;
  categories: Array<{ id: number; code: string; name: string }>;
  users: Array<{ id: number; name: string; email?: string | null; codigo_vendedor?: string | null }>;
  roles: Array<{ id: number; name: string }>;
  profile_types: Array<{ value: string; label: string }>;
  rule_types: Array<{ value: CommissionProfileRule["rule_type"]; label: string }>;
};

export type CommissionProfileSummary = {
  rows: Array<{
    user_id: number;
    user_name?: string | null;
    seller_code?: string | null;
    profile_note?: string | null;
    sales_count: number;
    units: number;
    assigned_turns?: number;
    target_usd?: number;
    sales_usd: number;
    sales_cop: number;
    avg_trm?: number | null;
    fulfillment_pct?: number | null;
    eligible: boolean;
    applied_commission_pct: number;
    commission_usd: number;
    commission_cop?: number;
    rules?: Array<{
      rule_id?: number;
      rule_type: CommissionProfileRule["rule_type"];
      provider_name?: string | null;
      brand?: string | null;
      product_code?: string | null;
      category_code?: string | null;
      category_name?: string | null;
      participation_pct?: number;
      base_target_usd?: number;
      target_usd?: number;
      target_turns?: number | null;
      sales_count: number;
      units?: number;
      sales_usd: number;
      sales_cop?: number;
      avg_trm?: number | null;
      fulfillment_pct?: number | null;
      eligible?: boolean;
      applied_commission_pct: number;
      commission_usd: number;
      commission_cop?: number;
    }>;
  }>;
  totals: {
    sales_usd: number;
    sales_cop: number;
    avg_trm?: number | null;
    target_usd?: number;
    commission_usd: number;
    commission_cop?: number;
    sales_count: number;
  };
};

export type MyProfileCommissions = {
  budgets: Array<{
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    is_closed: boolean;
    closed_at?: string | null;
  }>;
  selected_budget_id: number | null;
  source: "live" | "snapshot" | null;
  rows: Array<CommissionProfileSummary["rows"][number] & {
    profile_id: number | null;
    profile_name: string;
    profile_type: string;
  }>;
  totals: CommissionProfileSummary["totals"];
};

export async function getMyProfileCommissions(budgetId?: number) {
  const { data } = await api.get("/commission-profiles/my", {
    params: budgetId ? { budget_id: budgetId } : undefined,
  });
  return data as MyProfileCommissions;
}

export async function getCommissionProfiles(params?: { budget_id?: number | null; search?: string; include_archived?: boolean }) {
  const { data } = await api.get("/commission-profiles", { params });
  return data.profiles as CommissionProfile[];
}

export async function getCommissionProfileOptions() {
  const { data } = await api.get("/commission-profiles/options");
  return data as CommissionProfileOptions;
}

export async function createCommissionProfile(payload: CommissionProfilePayload) {
  const { data } = await api.post("/commission-profiles", payload);
  return data.profile as CommissionProfile;
}

export async function updateCommissionProfile(id: number, payload: CommissionProfilePayload) {
  const { data } = await api.put(`/commission-profiles/${id}`, payload);
  return data.profile as CommissionProfile;
}

export async function deleteCommissionProfile(id: number) {
  const { data } = await api.delete(`/commission-profiles/${id}`);
  return data;
}

export async function setCommissionProfileStatus(id: number, status: "active" | "inactive") {
  const { data } = await api.patch(`/commission-profiles/${id}/status`, { status });
  return data as { status: "active" | "inactive" };
}

export async function getCommissionProfileSummary(id: number, budgetId?: number | null) {
  const { data } = await api.get(`/commission-profiles/${id}/summary`, {
    params: { budget_id: budgetId || undefined },
  });
  return data as CommissionProfileSummary;
}

export async function getCommissionProfileEarners(params?: { budget_id?: number | null; profile_id?: number | null }) {
  const { data } = await api.get("/commission-profiles/earners", { params });
  return data as CommissionProfileSummary;
}

export function commissionProfileEarnersExportUrl(params?: { budget_id?: number | null; profile_id?: number | null }) {
  const query = new URLSearchParams();
  if (params?.budget_id) query.set("budget_id", String(params.budget_id));
  if (params?.profile_id) query.set("profile_id", String(params.profile_id));
  const suffix = query.toString();
  return `/api/v1/commission-profiles/earners/export${suffix ? `?${suffix}` : ""}`;
}
