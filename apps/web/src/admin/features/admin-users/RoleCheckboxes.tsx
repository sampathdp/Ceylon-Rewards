import { CheckField } from "@/admin/components/ui/Form";
import type { RoleRow } from "./types";

/** Role choices as checkbox tiles; works inside any form (no client state needed). */
export function RoleCheckboxes({
  roles,
  selected = [],
  idPrefix,
}: {
  roles: RoleRow[];
  selected?: string[];
  idPrefix: string;
}) {
  return (
    <fieldset>
      <legend className="sr-only">Roles (1 to 5)</legend>
      <div className="grid gap-2 sm:grid-cols-2">
        {roles.map((role) => (
          <CheckField
            key={role.name}
            id={`${idPrefix}-${role.name}`}
            name="roles"
            value={role.name}
            defaultChecked={selected.includes(role.name)}
            label={role.label}
            description={role.description ?? undefined}
          />
        ))}
      </div>
    </fieldset>
  );
}
