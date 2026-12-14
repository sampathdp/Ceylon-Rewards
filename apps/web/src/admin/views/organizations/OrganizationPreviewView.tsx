"use client";

import { useEffect, useState } from "react";
import { Alert } from "@/admin/components/ui/Form";
import { adminApi } from "@/admin/lib/api/client";
import { adminHref } from "@/admin/lib/paths";
import { Blocks } from "@/components/org-site/Blocks";
import { orgFontVariables } from "@/components/org-site/fonts";
import { SiteShell } from "@/components/org-site/SiteShell";
import type { Site, SiteMembership, SitePage } from "@/lib/org-site/types";
import { Spinner, describe, orgPath, useOrganizationAddress } from "./shared";

type Preview = { site: Site; page: SitePage; membership: SiteMembership };

/**
 * Draft preview of an organization website page, only for signed-in administrators with page
 * access. Never cached and never indexed (the admin area sends no-store and noindex headers).
 */
export function OrganizationPreviewView() {
  const { organization: id, rest } = useOrganizationAddress();
  const slug = decodeURIComponent(rest[1] ?? "home");
  const [data, setData] = useState<Preview | null>(null);
  const [error, setError] = useState("");

  useEffect(() => {
    if (!id) return;
    let live = true;
    adminApi
      .get<{ data: Preview }>(
        orgPath(id, `/website/preview?page=${encodeURIComponent(slug === "_" ? "home" : slug)}`),
      )
      .then((r) => live && setData(r.data))
      .catch((cause: unknown) => live && setError(describe(cause)));
    return () => {
      live = false;
    };
  }, [id, slug]);

  if (error) return <Alert>{error}</Alert>;
  if (!data) return <Spinner label="Loading preview…" />;

  const banner = (
    <div className="flex flex-wrap items-center justify-between gap-2 bg-[#1c1606] px-4 py-2 text-[13px] text-[#f5e3a8]">
      <span>
        Preview of <strong>{data.site.website.display_name}</strong> · {data.page.title} · draft
        content, status {data.site.website.status}
      </span>
      <a className="font-semibold underline" href={adminHref(`/organizations/${id}`)}>
        Back to the organization
      </a>
    </div>
  );

  return (
    <div className={`${orgFontVariables} -m-4 sm:-m-6`}>
      <SiteShell site={data.site} banner={banner}>
        <Blocks
          blocks={data.page.blocks}
          ctx={{
            site: data.site,
            media: data.page.media,
            membership: data.membership,
            preview: true,
            path: data.page.path,
          }}
        />
      </SiteShell>
    </div>
  );
}
