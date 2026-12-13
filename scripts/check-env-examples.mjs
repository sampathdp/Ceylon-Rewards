import { execFileSync } from "node:child_process";
import { readFileSync } from "node:fs";

const tracked = execFileSync("git", ["ls-files", "-z"], { encoding: "utf8" })
  .split("\0")
  .filter(Boolean);
let failed = false;
for (const file of tracked.filter((path) => /\.env(?:\.[^/]+)?\.example$/.test(path))) {
  const lines = readFileSync(file, "utf8").split(/\r?\n/);
  lines.forEach((line, index) => {
    const match = /^([A-Z0-9_]*(?:PASSWORD|TOKEN|SECRET|PRIVATE_KEY|APP_KEY))=([^#]*)/.exec(line);
    if (!match) return;
    const [, key, raw] = match;
    const value = raw.trim();
    if (!value || /^(null|none|change-me|replace-me|your-value)$/i.test(value)) return;
    // The test fixture has a documented throwaway APP_KEY, never a production credential.
    if (file.endsWith(".env.testing.example") && key === "APP_KEY") return;
    process.stderr.write(
      `Nonempty secret-like value in ${file}:${index + 1} (${key}); value withheld.\n`,
    );
    failed = true;
  });
}
if (failed) process.exit(1);
process.stdout.write("Tracked environment examples contain no populated secret values.\n");
