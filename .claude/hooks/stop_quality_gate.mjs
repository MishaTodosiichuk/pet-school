#!/usr/bin/env node

import fs from "node:fs";
import path from "node:path";
import { spawnSync } from "node:child_process";
import { getChangedFiles as gitChangedFiles } from "./changed_files.mjs";

const IS_WINDOWS = process.platform === "win32";

// A full test suite runs far longer than the previous 180s cap: the cap killed `artisan test`
// mid-run, so a passing suite was reported as a failed check.
const VERIFICATION_TIMEOUT_MS = 1800000;

// npm ships as npm.cmd on Windows, and Node refuses to spawn .cmd/.bat without a shell
// (spawnSync gives EINVAL). Routing npm through cmd.exe keeps run() on shell:false, so the
// PHP commands below are still passed as an argv array with no quoting surprises.
const NPM_BIN = IS_WINDOWS ? "npm.cmd" : "npm";

function npmCommand(args) {
    return IS_WINDOWS ? ["cmd.exe", ["/c", "npm", ...args]] : ["npm", args];
}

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

function run(command, args, cwd, timeoutMs = 120000) {
    const result = spawnSync(command, args, {
        cwd,
        encoding: "utf8",
        timeout: timeoutMs,
        shell: false,
    });

    const output = `${result.stdout || ""}${result.stderr || ""}`;

    return {
        status: typeof result.status === "number" ? result.status : 1,
        output: output.slice(-8000),
        error: result.error ? String(result.error.message || result.error) : "",
    };
}

function commandExists(command, cwd) {
    const check = IS_WINDOWS
        ? run("where", [command], cwd, 10000)
        : run("which", [command], cwd, 10000);

    return check.status === 0;
}

function fileExists(root, relativePath) {
    return fs.existsSync(path.join(root, relativePath));
}

function getChangedFiles(root) {
    if (!commandExists("git", root)) {
        return [];
    }

    return gitChangedFiles(root) || [];
}

function hasAnyExtension(files, extensions) {
    return files.some((file) => {
        const lower = file.toLowerCase();
        return extensions.some((ext) => lower.endsWith(ext));
    });
}

function includesAny(text, needles) {
    const lower = text.toLowerCase();
    return needles.some((needle) => lower.includes(needle.toLowerCase()));
}

function sendStopFeedback(message) {
    process.stdout.write(
        JSON.stringify({
            hookSpecificOutput: {
                hookEventName: "Stop",
                additionalContext: message,
            },
        })
    );
}

const payload = readStdinJson();
const root = path.resolve(payload.cwd || process.cwd());

const stopHookActive = Boolean(payload.stop_hook_active);
const lastAssistantMessage = String(payload.last_assistant_message || "");

if (stopHookActive) {
    process.exit(0);
}

const changedFiles = getChangedFiles(root);

const touchedPhp = hasAnyExtension(changedFiles, [".php"]);
const touchedJs = hasAnyExtension(changedFiles, [
    ".js",
    ".jsx",
    ".ts",
    ".tsx",
    ".vue",
    ".mjs",
    ".cjs",
]);

const changedSomething = changedFiles.length > 0;

if (!changedSomething) {
    const hasSkillMention = includesAny(lastAssistantMessage, [
        "active skills",
        "active skill",
        "активні skills",
        "активні скіли",
        "використані skills",
        "використані скіли",
        "mandatory-code-workflow",
    ]);

    if (!hasSkillMention) {
        sendStopFeedback(`
STOP QUALITY GATE

Before finishing, explicitly state which project skills are active.

Required:
- mandatory-code-workflow is active if present.
- Do not claim that no skills are active unless .claude/skills is empty.

Continue with a corrected final response.
`);
    }

    process.exit(0);
}

const missing = [];

if (
    !includesAny(lastAssistantMessage, [
        "active skills",
        "active skill",
        "активні skills",
        "активні скіли",
        "використані skills",
        "використані скіли",
        "mandatory-code-workflow",
    ])
) {
    missing.push("Active skills used");
}

if (
    !includesAny(lastAssistantMessage, [
        "files changed",
        "changed files",
        "змінені файли",
        "змінені файли",
        "файли змінено",
    ])
) {
    missing.push("Changed files");
}

if (
    !includesAny(lastAssistantMessage, [
        "verification",
        "перевірка",
        "перевірки",
        "build",
        "compile",
        "test",
        "phpstan",
        "pint",
        "npm",
    ])
) {
    missing.push("Verification");
}

const verificationCommands = [];

// vendor/bin/pint and vendor/bin/phpstan are PHP scripts with a shebang. Windows cannot execute
// them directly, so spawnSync with shell:false failed with ENOENT before the tool ever ran.
// Going through the php binary works on every platform.
if (touchedPhp && commandExists("php", root)) {
    if (fileExists(root, "vendor/bin/pint")) {
        verificationCommands.push(["php", ["vendor/bin/pint", "--test"]]);
    }

    if (fileExists(root, "vendor/bin/phpstan")) {
        // Without the `analyse` command phpstan only prints its help and exits 0,
        // so the check passed without analysing anything.
        verificationCommands.push([
            "php",
            ["vendor/bin/phpstan", "analyse", "--memory-limit=1G", "--no-progress"],
        ]);
    }

    if (fileExists(root, "artisan")) {
        // The whole suite still runs: --parallel only spreads it over processes (needs brianium/paratest,
        // without it artisan refuses the flag, so the plain run is kept as the fallback).
        verificationCommands.push([
            "php",
            fileExists(root, "vendor/brianium/paratest")
                ? ["artisan", "test", "--parallel"]
                : ["artisan", "test"],
        ]);
    }
}

if (touchedJs && fileExists(root, "package.json")) {
    if (commandExists(NPM_BIN, root)) {
        verificationCommands.push(npmCommand(["run", "lint", "--if-present"]));
        verificationCommands.push(npmCommand(["run", "typecheck", "--if-present"]));
        verificationCommands.push(npmCommand(["test", "--if-present"]));
    }
}

const failedChecks = [];

for (const [command, args] of verificationCommands) {
    const result = run(command, args, root, VERIFICATION_TIMEOUT_MS);

    if (result.status !== 0) {
        failedChecks.push(`$ ${command} ${args.join(" ")}\n${result.output || result.error}`);
    }
}

if (failedChecks.length > 0) {
    sendStopFeedback(`
STOP QUALITY GATE FAILED

Claude changed files, but verification failed.

Changed files:
${changedFiles.map((file) => `- ${file}`).join("\n")}

Failed checks:
${failedChecks.join("\n\n")}

Continue working. Fix the errors, rerun verification, and only then finish.
`);
    process.exit(0);
}

if (missing.length > 0) {
    sendStopFeedback(`
STOP QUALITY GATE

Claude changed files, but the final response is missing required sections.

Changed files:
${changedFiles.map((file) => `- ${file}`).join("\n")}

Missing sections:
${missing.map((item) => `- ${item}`).join("\n")}

Continue with a corrected final response containing:
- Active skills used
- Files changed
- Exact behavior changed
- Verification command
- Verification result
- Anything not verified
`);
    process.exit(0);
}

process.exit(0);
