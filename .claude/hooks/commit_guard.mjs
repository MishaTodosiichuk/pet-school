#!/usr/bin/env node

// Makes sure a commit made by Claude goes through the .githooks/commit-msg changelog check:
// the hook must be enabled and must not be skipped.

import fs from "node:fs";
import path from "node:path";
import { spawnSync } from "node:child_process";

const HOOKS_PATH = ".githooks";
const GIT_COMMIT_PATTERN = /\bgit\b(?:\s+-[cC]\s+\S+|\s+--?[\w-]+(?:=\S+)?)*\s+commit\b/;
const NO_VERIFY_PATTERN = /(?:^|\s)(?:--no-verify|-n)(?=\s|$)/;

function readStdinJson() {
    try {
        const raw = fs.readFileSync(0, "utf8");
        if (!raw.trim()) {
            return {};
        }

        return JSON.parse(raw);
    } catch {
        return {};
    }
}

function deny(reason) {
    process.stdout.write(
        JSON.stringify({
            hookSpecificOutput: {
                hookEventName: "PreToolUse",
                permissionDecision: "deny",
                permissionDecisionReason: reason,
            },
        })
    );
    process.exit(0);
}

const payload = readStdinJson();
const root = path.resolve(payload.cwd || process.cwd());
const command = String(payload.tool_input?.command || "");
const commitMatch = command.match(GIT_COMMIT_PATTERN);

if (!commitMatch) {
    process.exit(0);
}

// Only the commit invocation itself is checked, so `git log -n 5 && git commit ...` is not denied.
const commitInvocation = command.slice(commitMatch.index).split(/&&|\|\||;|\r?\n/)[0];

if (NO_VERIFY_PATTERN.test(commitInvocation)) {
    deny("Commits must not skip hooks: remove --no-verify / -n. The commit-msg hook checks the changelog body.");
}

const hooksPath = spawnSync("git", ["config", "--get", "core.hooksPath"], {
    cwd: root,
    encoding: "utf8",
    shell: false,
});

if (String(hooksPath.stdout || "").trim() !== HOOKS_PATH) {
    deny(
        `The changelog commit-msg hook is not enabled. Run \`git config core.hooksPath ${HOOKS_PATH}\` and commit again.`
    );
}

process.exit(0);
