<?php
// Isolated V2 preview data and fields; no persistence endpoints.
$av2Definition = json_decode(<<<'AV2JSON'
{
  "key": "salary-basis",
  "title": "Salary Calculation Basis",
  "description": "Configure the basis for attendance-related monetary previews.",
  "icon": "calculator",
  "sections": [
    {
      "title": "Information",
      "fields": [
        {
          "key": "name",
          "label": "Basis name",
          "type": "text",
          "default": "",
          "required": true
        },
        {
          "key": "description",
          "label": "Description",
          "type": "textarea",
          "default": ""
        },
        {
          "key": "active",
          "label": "Active",
          "type": "checkbox",
          "default": true
        }
      ]
    },
    {
      "title": "Salary calculation",
      "fields": [
        {
          "key": "component",
          "label": "Eligible salary component",
          "type": "select",
          "default": "Basic",
          "options": [
            "Basic",
            "Gross",
            "Selected eligible components"
          ]
        },
        {
          "key": "components",
          "label": "Selected components (demo)",
          "type": "text",
          "default": "",
          "when": {
            "component": [
              "Selected eligible components"
            ]
          }
        },
        {
          "key": "divisor",
          "label": "Working-day divisor",
          "type": "select",
          "default": "Scheduled working days",
          "options": [
            "Scheduled working days",
            "Fixed working days"
          ]
        },
        {
          "key": "days",
          "label": "Fixed working days",
          "type": "number",
          "default": 26,
          "min": 1,
          "max": 31,
          "step": 1,
          "when": {
            "divisor": [
              "Fixed working days"
            ]
          }
        },
        {
          "key": "daily_minutes",
          "label": "Scheduled daily minutes",
          "type": "number",
          "default": 480,
          "min": 1,
          "max": 1440,
          "step": 1
        },
        {
          "key": "rounding",
          "label": "Rounding",
          "type": "select",
          "default": "2 decimals",
          "options": [
            "2 decimals",
            "Whole currency unit"
          ]
        },
        {
          "key": "limit",
          "label": "Maximum total attendance adjustment (preview only)",
          "type": "number",
          "default": 0,
          "min": 0,
          "max": 1000000,
          "step": 0.01
        }
      ]
    },
    {
      "title": "Applicability & effective dates",
      "fields": [
        {
          "key": "scope",
          "label": "Scope",
          "type": "select",
          "default": "Company",
          "options": [
            "Company",
            "Branch",
            "Department",
            "Designation",
            "Employee"
          ]
        },
        {
          "key": "target",
          "label": "Scope target (demo identifier)",
          "type": "text",
          "default": "",
          "required": true,
          "when": {
            "scope": [
              "Branch",
              "Department",
              "Designation",
              "Employee"
            ]
          }
        },
        {
          "key": "from",
          "label": "Effective from",
          "type": "date",
          "default": "2026-12-05",
          "required": true
        },
        {
          "key": "to",
          "label": "Effective to",
          "type": "date",
          "default": ""
        }
      ]
    }
  ],
  "records": [
    {
      "name": "Company Salary Basis"
    }
  ],
  "preview": "salary"
}
AV2JSON
, true);
require __DIR__ . '/../partials/workspace.php';
