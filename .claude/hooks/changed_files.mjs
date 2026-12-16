// Shared by the Stop hooks: every uncommitted file of the working tree — unstaged, staged and new
// (untracked) alike. `git diff --name-only` saw only unstaged changes of tracked files.

import {spawnSync} from "node:child_process";

/**
 * @returns {string[] | null} changed paths relative to the repository root; renames give the new path; null when git fails
 */
export function getChangedFiles(root) {
    const result = spawnSync("git", ["status", "--porcelain", "--untracked-files=all"], {
        cwd: root,
        encoding: "utf8",
        shell: false,
    });

    if (result.status !== 0) {
        return null;
    }

    return String(result.stdout || "")
        .split(/\r?\n/)
        .filter(Boolean)
        .map((line) => line.slice(3).split(" -> ").pop().replace(/^"|"$/g, ""));
}
