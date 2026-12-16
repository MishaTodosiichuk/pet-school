#!/usr/bin/env node

// Validates that a commit message carries a changelog body. The release changelog is built
// from commit messages, so every commit must say what it changed, one bullet per change.

import fs from "node:fs";
import {pathToFileURL} from "node:url";

const TYPES = ["feat", "fix", "refactor", "perf", "docs", "test", "build", "ci", "chore", "style", "revert"];
const SUBJECT_MAX_LENGTH = 120;
const SUBJECT_PATTERN = new RegExp(`^(${TYPES.join("|")})(\\([^()\\s][^()]*\\))?!?: \\S.*$`);
const SKIPPED_SUBJECT_PATTERN = /^(Merge |Revert "|fixup! |squash! |amend! )/;
const TRAILER_PATTERN = /^[A-Za-z][A-Za-z-]*: \S/;
const BULLET_PATTERN = /^- \S.{9,}$/;
// Any AI attribution is forbidden (CLAUDE.md), not only the Co-Authored-By trailer.
const AI_ATTRIBUTION_PATTERN = /^co-authored-by:.*(claude|anthropic)|generated (with|by) \[?claude|noreply@anthropic\.com/im;

export const FORMAT_EXAMPLE = `type(scope): short summary of the change (task name)

- What changed in behavior and why, one bullet per change.
- Another change made in this commit.

type: ${TYPES.join(" | ")}
No "Co-Authored-By: Claude ..." / Anthropic trailers.`;

export function cleanMessage(text) {
    return text
        .replace(/\r\n/g, "\n")
        .split("\n")
        .filter((line) => !line.startsWith("#"))
        .map((line) => line.trimEnd())
        .join("\n")
        .trim();
}

export function validateCommitMessage(text) {
    const lines = cleanMessage(text).split("\n");
    const subject = lines[0] || "";

    // Applies to every commit, merges and fixups included.
    if (AI_ATTRIBUTION_PATTERN.test(lines.join("\n"))) {
        return ['Remove the AI attribution (Co-Authored-By trailer, "Generated with" line or anthropic address): it is forbidden in commits'];
    }

    if (SKIPPED_SUBJECT_PATTERN.test(subject)) {
        return [];
    }

    const errors = [];

    if (!SUBJECT_PATTERN.test(subject)) {
        errors.push(`Subject must be "type(scope): summary", got: "${subject}"`);
    }

    if (subject.length > SUBJECT_MAX_LENGTH) {
        errors.push(`Subject is ${subject.length} characters, the limit is ${SUBJECT_MAX_LENGTH}`);
    }

    if (lines.length > 1 && lines[1] !== "") {
        errors.push("The second line must be empty");
    }

    const body = lines.slice(2);

    while (body.length > 0 && (body[body.length - 1] === "" || TRAILER_PATTERN.test(body[body.length - 1]))) {
        body.pop();
    }

    if (!body.some((line) => BULLET_PATTERN.test(line))) {
        errors.push('The body must list the changes as "- " bullets (at least one, 10+ characters)');
    }

    return errors;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    const file = process.argv[2];
    const errors = validateCommitMessage(file ? fs.readFileSync(file, "utf8") : "");

    if (errors.length > 0) {
        process.stderr.write(
            `\nCommit rejected: the message must be a changelog entry.\n\n` +
            `${errors.map((error) => `  - ${error}`).join("\n")}\n\n` +
            `Expected format:\n\n${FORMAT_EXAMPLE}\n\n`
        );
        process.exit(1);
    }
}
