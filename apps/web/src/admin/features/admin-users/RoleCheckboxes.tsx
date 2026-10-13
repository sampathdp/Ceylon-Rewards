import type { RoleRow } from "./types";

/** Role choices as checkboxes; works inside any form (no client state needed). */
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
    <fieldset className="space-y-2">
      <legend className="text-sm font-medium">Roles (1 to 5)</legend>
      {roles.map((role) => (
        <label
          key={role.name}
          htmlFor={`${idPrefix}-${role.name}`}
          className="flex items-start gap-2 text-sm"
        >
          <input
            id={`${idPrefix}-${role.name}`}
            type="checkbox"
            name="roles"
            value={role.name}
            defaultChecked={selected.includes(role.name)}
            className="mt-1"
          />
          <span>
            {role.label}
            {role.description && (
              <span className="block text-xs text-muted">{role.description}</span>
            )}
          </span>
        </label>
      ))}
    </fieldset>
  );
}
