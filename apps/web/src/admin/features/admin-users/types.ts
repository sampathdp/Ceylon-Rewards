export type AdminUserRow = {
  id: string;
  email: string;
  name: string | null;
  job_title: string | null;
  status: string;
  last_login_at: string | null;
  roles: { name: string; label: string }[];
  created_at: string | null;
};

export type RoleRow = {
  name: string;
  label: string;
  description: string | null;
  is_system: boolean;
  permissions: string[];
};
