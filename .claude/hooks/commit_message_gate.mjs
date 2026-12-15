#!/usr/bin/env node

// Stop hook. The developer commits in the IDE, Claude writes the commit message: when the working
// tree has uncommitted changes, Claude cannot finish until <git dir>/claude-commit-msg.txt holds
// a message that .githooks/commit-msg accepts and is newer than the last change.
// git's commit.template points at that file, so the IDE fills its commit field with it.

import fs from "node:fs";
import path from "node:path";
import {spawnSync} from "node:child_process";
import {pathToFileURL} from "node:url";

const MESSAGE_FILE_NAME = "claude-commit-msg.txt";

function readStdinJson() {
    try {
        const raw = fs.readFileSync(0, "utf8");

        return raw.trim() ? JSON.parse(raw) : {};
    } catch {
        return {};
    }
}

function git(args, cwd) {
    const result = spawnSync("git", args, {cwd, encoding: "utf8", shell: false});

    return result.status === 0 ? String(result.stdout || "") : null;
}

function block(reason) {
    process.stdout.write(JSON.stringify({decision: "block", reason}));
    process.exit(0);
}

const payload = readStdinJson();

// A second Stop in a row after a block: let Claude finish instead of looping.
if (payload.stop_hook_active) {
    process.exit(0);
}

const cwd = path.resolve(payload.cwd || process.cwd());
const root = (git(["rev-parse", "--show-toplevel"], cwd) || "").trim();
const gitDir = (git(["rev-parse", "--absolute-git-dir"], cwd) || "").trim();

if (!root || !gitDir) {
    process.exit(0);
}

// Tracked changes and untracked files alike; renames report the new path.
const changedFiles = (git(["status", "--porcelain", "--untracked-files=all"], root) || "")
    .split(/\r?\n/)
    .filter(Boolean)
    .map((line) => line.slice(3).split(" -> ").pop().replace(/^"|"$/g, ""));

if (changedFiles.length === 0) {
    process.exit(0);
}

const {FORMAT_EXAMPLE, validateCommitMessage} = await import(
    pathToFileURL(path.join(root, ".githooks", "commit_changelog.mjs")).href
    );

const messageFile = path.join(gitDir, MESSAGE_FILE_NAME);

function problem() {
    let stat;

    try {
        stat = fs.statSync(messageFile);
    } catch {
        return `${messageFile} does not exist`;
    }

    const errors = validateCommitMessage(fs.readFileSync(messageFile, "utf8"));

    if (errors.length > 0) {
        return errors.join("; ");
    }

    const newestChange = Math.max(
        0,
        ...changedFiles.map((file) => {
            try {
                return fs.statSync(path.join(root, file)).mtimeMs;
            } catch {
                return 0;
            }
        })
    );

    return stat.mtimeMs < newestChange ? `${messageFile} is older than the last change` : "";
}

const error = problem();

if (error) {
    block(`
STOP COMMIT MESSAGE GATE

The working tree has uncommitted changes. The developer commits them in the IDE, where the commit
field is filled from ${messageFile} (commit.template). Problem: ${error}.

Write the commit message for all uncommitted changes into that file with the Write tool,
in the format .githooks/commit-msg accepts:

${FORMAT_EXAMPLE}

Do not commit yourself unless the user asked.
`);
}

process.exit(0);
