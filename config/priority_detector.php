<?php

/**
 * Aapatma Saath
 * Automatic Emergency Priority Detection
 *
 * This is a rule-based decision-support feature.
 * It does not replace professional emergency assessment.
 */

function detect_emergency_priority($emergencyType, $description)
{
    $type = strtolower(trim((string)$emergencyType));
    $description = strtolower(trim((string)$description));

    // Critical priority keywords
    $criticalKeywords = [
        "unconscious",
        "not breathing",
        "difficulty breathing",
        "severe bleeding",
        "heavy bleeding",
        "major accident",
        "multiple injuries",
        "trapped",
        "building collapse",
        "spreading fire",
        "explosion",
        "cardiac arrest",
        "severe burns",
        "life threatening",
        "critical condition"
    ];

    // High priority keywords
    $highKeywords = [
        "snake bite",
        "snakebite",
        "serious injury",
        "bleeding",
        "burn injury",
        "fire",
        "fracture",
        "chest pain",
        "injured",
        "smoke",
        "poisoning",
        "electric shock",
        "severe pain"
    ];

    // Check critical keywords first
    foreach ($criticalKeywords as $keyword) {

        if (strpos($description, $keyword) !== false) {
            return "Critical";
        }
    }

    // Check high priority keywords
    foreach ($highKeywords as $keyword) {

        if (strpos($description, $keyword) !== false) {
            return "High";
        }
    }

    // Apply emergency-type defaults
    switch ($type) {

        case "snake bite":
            return "High";

        case "fire":
            return "High";

        case "accident":
            return "Medium";

        default:
            return "Low";
    }
}