<!DOCTYPE html>
<html lang="{{ $formLanguage }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('Submission Report') }} - {{ $visit->id }}</title>
    <style>

        body {
            font-family: 'Helvetica Neue', 'Arial', 'Cairo', sans-serif;
            line-height: 1.7;
            margin: 0;
            padding: 25px 15px;
            color: #1a1a1a;
            direction: ltr;
            text-align: left;
            background-color: #ffffff;
        }

        .arabic {
            direction: rtl;
            text-align: right;
        }
        
        .container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px 15px;
            border-top: 5px solid #005eb8;
            border-bottom: 2px solid #005eb8;
            background: linear-gradient(to bottom, #f8fbff 0%, #ffffff 100%);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .header h1 {
            color: #005eb8;
            margin: 0 0 8px 0;
            font-size: 26px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .header .subtitle {
            color: #666;
            font-size: 11px;
            font-weight: 400;
            margin: 5px 0 0 0;
            font-style: italic;
        }
        
        .submission-info {
            margin-bottom: 35px;
            padding: 20px;
            background: linear-gradient(to bottom, #f8fbff 0%, #ffffff 100%);
            border: 1px solid #d0e4f7;
            border-left: 4px solid #005eb8;
            page-break-inside: avoid;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .arabic .submission-info {
            border-left: 1px solid #d0e4f7;
            border-right: 4px solid #005eb8;
        }
        
        .info-header {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #005eb8;
        }
        
        .info-header h2 {
            margin: 0 0 5px 0;
            font-size: 15px;
            font-weight: 700;
            color: #005eb8;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .info-subtitle {
            font-size: 10px;
            color: #777;
            margin-top: 5px;
            font-style: italic;
        }
        
        .info-sections {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            width: 100%;
            margin-top: 15px;
        }
        
        .info-section {
            flex: 1;
            min-width: 200px;
            background-color: #ffffff;
            padding: 15px;
            border: 1px solid #e0e0e0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        
        .scoring-section {
            flex: 1 1 100%;
            background: linear-gradient(135deg, #e8f4f8 0%, #f0f9ff 100%);
            border: 2px solid #005eb8;
            padding: 18px;
            box-shadow: 0 2px 4px rgba(0,94,184,0.15);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .section-header {
            margin: 0 0 12px 0;
            font-size: 12px;
            font-weight: 700;
            color: #005eb8;
            text-transform: uppercase;
            padding-bottom: 6px;
            border-bottom: 2px solid #005eb8;
            letter-spacing: 0.5px;
        }
        
        .info-grid {
            display: table;
            width: 100%;
        }
        
        .scoring-grid {
            display: flex;
            justify-content: center;
            align-items: stretch;
            gap: 15px;
            width: 100%;
            text-align: center;
        }
        
        .info-item {
            padding: 6px 0;
            line-height: 1.9;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 700;
            color: #2c3e50;
            font-size: 10px;
            display: inline-block;
            min-width: 120px;
        }
        
        .info-value {
            color: #34495e;
            font-size: 10px;
            font-weight: 400;
            display: inline-block;
            margin-left: 10px;
        }
        
        .score-item {
            flex: 1;
            background-color: white;
            padding: 15px;
            border: 2px solid #d0e4f7;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-width: 160px;
            min-height: 120px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.06);
        }
        
        .main-score {
            background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
            border: 3px solid #005eb8;
            box-shadow: 0 3px 6px rgba(0,94,184,0.2);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .score-label {
            font-size: 9px;
            font-weight: 700;
            color: #005eb8;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .score-value {
            font-size: 15px;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .score-value-large {
            font-size: 32px;
            font-weight: 700;
            color: #005eb8;
            margin-bottom: 5px;
            line-height: 1;
        }
        
        .score-percentage {
            font-size: 11px;
            font-weight: 600;
            color: #005eb8;
            margin-top: 5px;
        }
        
        .status-pass {
            color: #27ae60;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .status-fail {
            color: #e74c3c;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .arabic .info-item {
            flex-direction: row-reverse;
        }
        
        .arabic .info-label {
            text-align: right;
        }
        
        .arabic .info-value {
            text-align: left;
        }
        
        .sections-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .section {
            margin-bottom: 25px;
            margin-left: 0;
            padding: 0;
            border: 1px solid #d0e4f7;
            border-left: 4px solid #005eb8;
            page-break-inside: avoid;
            list-style: none;
            background-color: white;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        }
        
        .arabic .section {
            border-left: 1px solid #d0e4f7;
            border-right: 4px solid #005eb8;
        }
        
        .section-title {
            background: linear-gradient(to right, #005eb8 0%, #0073e6 100%);
            padding: 12px 18px;
            font-weight: 700;
            font-size: 13px;
            color: white;
            page-break-after: avoid;
            text-transform: uppercase;
            letter-spacing: 1px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .arabic .section-title {
            padding: 10px 15px;
        }
        
        .section-bullet {
            font-weight: 700;
        }
        
        .arabic .section-bullet {
            margin-right: 0;
        }
        
        .subsections-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .subsection {
            margin-left: 25px;
            margin-bottom: 18px;
            border: none;
            page-break-inside: avoid;
            list-style: none;
            background: linear-gradient(to bottom, #fafbfc 0%, #ffffff 100%);
            padding: 12px 15px;
            border-left: 3px solid #d0e4f7;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .subsection-title {
            background-color: transparent;
            padding: 6px 0;
            margin: 0 0 12px 0;
            font-weight: 700;
            font-size: 11px;
            color: #005eb8;
            page-break-inside: avoid;
            page-break-after: avoid;
            border-bottom: 2px solid #005eb8;
            letter-spacing: 0.5px;
        }
        
        .arabic .subsection {
            margin-left: 0;
            margin-right: 25px;
            border-left: none;
            border-right: 3px solid #d0e4f7;
        }
        
        .arabic .subsection-title {
            margin: 0 0 10px 0;
            padding: 5px 0;
        }
        
        .subsection-bullet {
            font-weight: 700;
        }
        
        .arabic .subsection-bullet {
            margin-right: 0;
        }
        
        .fields-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .field {
            margin: 0;
            padding: 12px 15px;
            background-color: white;
            page-break-inside: avoid;
            border-left: 3px solid #005eb8;
            list-style: none;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .arabic .field {
            margin: 0;
            padding: 12px 15px;
            border-left: none;
            border-right: 3px solid #005eb8;
        }
        
        .field-bullet {
            font-weight: 700;
            font-size: 11px;
        }
        
        .arabic .field-bullet {
            margin-right: 0;
        }
        
        .field-title {
            font-weight: 700;
            margin-bottom: 10px;
            color: #2c3e50;
            font-size: 10px;
            page-break-after: avoid;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .field-content {
            margin-bottom: 10px;
            color: #34495e;
            font-size: 10px;
            line-height: 1.7;
        }
        
        .checklist-options {
            margin-top: 8px;
            page-break-inside: avoid;
            list-style: none;
            margin-left: 0;
            padding-left: 0;
        }
        
        .checklist-option {
            margin-bottom: 10px;
            margin-left: 45px;
            padding: 10px 12px;
            background: linear-gradient(to right, #fafbfc 0%, #ffffff 100%);
            font-size: 10px;
            page-break-inside: avoid;
            border-left: 3px solid #d0e4f7;
            list-style: none;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .arabic .checklist-option {
            margin-left: 0;
            margin-right: 45px;
            padding: 10px 12px;
            border-left: none;
            border-right: 3px solid #d0e4f7;
        }
        
        .checklist-bullet {
            color: #666;
            font-size: 10px;
            font-weight: 700;
            margin-right: 5px;
        }
        
        .arabic .checklist-bullet {
            margin-right: 0;
            margin-left: 5px;
        }
        
        .comments-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .comment {
            margin: 12px 0;
            padding: 12px 15px;
            font-size: 10px;
            background: linear-gradient(to right, #fffef8 0%, #ffffff 100%);
            page-break-inside: avoid;
            border-left: 4px solid #f39c12;
            list-style: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .arabic .comment {
            margin-left: 0;
            padding: 12px 15px;
            border-left: none;
            border-right: 4px solid #f39c12;
        }
        
        .comment-bullet {
            font-weight: 700;
        }
        
        .arabic .comment-bullet {
            margin-right: 0;
        }
        
        .comment.manager {
            background: linear-gradient(to right, #fff9e6 0%, #fffef8 100%);
            border-left-color: #f39c12;
            border-left-width: 4px;
            direction: rtl;
            text-align: right;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .arabic .comment.manager {
            border-left-color: transparent;
            border-right-color: #f39c12;
            border-right-width: 4px;
        }
        
        .comment.admin {
            background: linear-gradient(to right, #f5f7fa 0%, #ffffff 100%);
            border-left-color: #7f8c8d;
            border-left-width: 4px;
            direction: ltr;
            text-align: left;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .arabic .comment.admin {
            border-left-color: transparent;
            border-right-color: #7f8c8d;
            border-right-width: 4px;
        }
        
        .comment.client {
            background: linear-gradient(to right, #e8f8f0 0%, #f0fdf4 100%);
            border-left-color: #27ae60;
            border-left-width: 4px;
            direction: ltr;
            text-align: left;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .arabic .comment.client {
            border-left-color: transparent;
            border-right-color: #27ae60;
            border-right-width: 4px;
        }
        
        .comment-header {
            font-weight: 700;
            margin-bottom: 8px;
            font-size: 9px;
            color: #2c3e50;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .comment-text {
            margin-bottom: 8px;
            color: #34495e;
            line-height: 1.7;
            font-size: 10px;
        }
        
        .comment-attachments {
            margin-top: 8px;
        }
        
        .attachment {
            display: inline-block;
            margin-right: 6px;
            margin-bottom: 6px;
            padding: 5px 10px;
            background: linear-gradient(to bottom, #f8f9fa 0%, #ffffff 100%);
            font-size: 9px;
            color: #34495e;
            border: 1px solid #d0e4f7;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .attachment a {
            color: #005eb8;
            text-decoration: none;
            font-weight: 600;
        }
        
        .score-info {
            margin-top: 12px;
            padding: 10px 12px;
            background: linear-gradient(135deg, #e8f4f8 0%, #f0f9ff 100%);
            font-size: 10px;
            color: #005eb8;
            border: 2px solid #005eb8;
            border-left: 4px solid #005eb8;
            font-weight: 600;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .no-content {
            text-align: center;
            color: #95a5a6;
            font-style: italic;
            padding: 40px;
            background: linear-gradient(to bottom, #fafbfc 0%, #ffffff 100%);
            border: 2px dashed #d0e4f7;
        }
        
        @media print {
            body {
                margin: 0 !important;
                padding: 25px 15px !important;
                background-color: white !important;
            }
            
            .container {
                max-width: 1140px !important;
                margin: 0 auto !important;
                padding: 0 15px !important;
            }
            
            .header {
                border-top: 5px solid #005eb8 !important;
                border-bottom: 2px solid #005eb8 !important;
                background: linear-gradient(to bottom, #f8fbff 0%, #ffffff 100%) !important;
                margin-bottom: 30px !important;
                padding: 20px 15px !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .header h1 {
                font-size: 24px !important;
                margin: 0 0 8px 0 !important;
                color: #005eb8 !important;
            }
            
            .header .subtitle {
                font-size: 11px !important;
                margin: 5px 0 0 0 !important;
                color: #666 !important;
            }
            
            .submission-info {
                background: linear-gradient(to bottom, #f8fbff 0%, #ffffff 100%) !important;
                border: 1px solid #d0e4f7 !important;
                border-left: 4px solid #005eb8 !important;
                margin-bottom: 35px !important;
                padding: 20px !important;
                page-break-inside: avoid;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .submission-info {
                border-left: 1px solid #d0e4f7 !important;
                border-right: 4px solid #005eb8 !important;
            }
            
            .info-header {
                margin-bottom: 20px !important;
                padding-bottom: 10px !important;
                border-bottom: 2px solid #005eb8 !important;
            }
            
            .info-header h2 {
                font-size: 15px !important;
                color: #005eb8 !important;
                margin: 0 0 5px 0 !important;
            }
            
            .info-subtitle {
                font-size: 10px !important;
                color: #777 !important;
                margin-top: 5px !important;
            }
            
            .info-sections {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 12px !important;
            }
            
            .info-section {
                flex: 1 !important;
                min-width: 200px !important;
                padding: 15px !important;
                background-color: #ffffff !important;
                border: 1px solid #e0e0e0 !important;
                box-shadow: 0 1px 3px rgba(0,0,0,0.08) !important;
            }
            
            .scoring-section {
                flex: 1 1 100% !important;
                background: linear-gradient(135deg, #e8f4f8 0%, #f0f9ff 100%) !important;
                border: 2px solid #005eb8 !important;
                padding: 18px !important;
                box-shadow: 0 2px 4px rgba(0,94,184,0.15) !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .scoring-grid {
                display: flex !important;
                justify-content: center !important;
                align-items: stretch !important;
                gap: 12px !important;
            }
            
            .score-item {
                flex: 1 !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: center !important;
                align-items: center !important;
                min-height: 110px !important;
            }
            
            .section-header {
                font-size: 12px !important;
                color: #0066cc !important;
            }
            
            .info-label {
                font-size: 10px !important;
            }
            
            .info-value {
                font-size: 10px !important;
            }
            
            .score-value-large {
                font-size: 24px !important;
                color: #0066cc !important;
            }
            
            .score-value {
                font-size: 13px !important;
            }
            
            .score-label {
                font-size: 9px !important;
            }
            
            .section {
                margin-bottom: 25px !important;
                border: 1px solid #d0e4f7 !important;
                border-left: 4px solid #005eb8 !important;
                box-shadow: 0 2px 4px rgba(0,0,0,0.08) !important;
            }
            
            .arabic .section {
                border-left: 1px solid #d0e4f7 !important;
                border-right: 4px solid #005eb8 !important;
            }
            
            .section-title {
                padding: 12px 18px !important;
                font-size: 13px !important;
                background: linear-gradient(to right, #005eb8 0%, #0073e6 100%) !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .subsection {
                margin-left: 25px !important;
                margin-bottom: 18px !important;
                padding: 12px 15px !important;
                background: linear-gradient(to bottom, #fafbfc 0%, #ffffff 100%) !important;
                border-left: 3px solid #d0e4f7 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .subsection {
                margin-left: 0 !important;
                margin-right: 25px !important;
                border-left: none !important;
                border-right: 3px solid #d0e4f7 !important;
            }
            
            .subsection-title {
                padding: 6px 0 !important;
                font-size: 11px !important;
                margin-bottom: 12px !important;
                border-bottom: 2px solid #005eb8 !important;
            }
            
            .section {
                background-color: white !important;
                border: 1px solid #ddd !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .section-title {
                background-color: #0066cc !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .subsection {
                background-color: #f9f9f9 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .subsection-title {
                background-color: transparent !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .field {
                margin: 0 !important;
                padding: 12px 15px !important;
                background-color: white !important;
                border-left: 3px solid #005eb8 !important;
                box-shadow: 0 1px 2px rgba(0,0,0,0.05) !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .field {
                margin: 0 !important;
                border-left: none !important;
                border-right: 3px solid #005eb8 !important;
            }
            
            .checklist-option {
                margin-left: 45px !important;
                margin-bottom: 10px !important;
                padding: 10px 12px !important;
                background: linear-gradient(to right, #fafbfc 0%, #ffffff 100%) !important;
                border-left: 3px solid #d0e4f7 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .checklist-option {
                margin-left: 0 !important;
                margin-right: 45px !important;
                border-left: none !important;
                border-right: 3px solid #d0e4f7 !important;
            }
            
            .comment {
                margin: 12px 0 !important;
                padding: 12px 15px !important;
                background: linear-gradient(to right, #fffef8 0%, #ffffff 100%) !important;
                border-left: 4px solid #f39c12 !important;
                box-shadow: 0 1px 3px rgba(0,0,0,0.08) !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .comment {
                border-left: none !important;
                border-right: 4px solid #f39c12 !important;
            }
            
            .comment.manager {
                background: linear-gradient(to right, #fff9e6 0%, #fffef8 100%) !important;
                border-left-color: #f39c12 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .comment.manager {
                border-left-color: transparent !important;
                border-right-color: #f39c12 !important;
            }
            
            .comment.admin {
                background: linear-gradient(to right, #f5f7fa 0%, #ffffff 100%) !important;
                border-left-color: #7f8c8d !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .comment.admin {
                border-left-color: transparent !important;
                border-right-color: #7f8c8d !important;
            }
            
            .comment.client {
                background: linear-gradient(to right, #e8f8f0 0%, #f0fdf4 100%) !important;
                border-left-color: #27ae60 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .arabic .comment.client {
                border-left-color: transparent !important;
                border-right-color: #27ae60 !important;
            }
            
            .attachment {
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .score-info {
                background-color: #e8f4f8 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            
            .sections-list,
            .subsections-list,
            .fields-list,
            .checklist-options,
            .comments-list {
                list-style: none;
            }
            
            .section {
                page-break-inside: avoid;
            }
            
            .subsection {
                page-break-inside: avoid;
            }
            
            .field {
                page-break-inside: avoid;
            }
            
            .checklist-option {
                page-break-inside: avoid;
            }
            
            .comment {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="{{ $formLanguage === 'ar' ? 'arabic' : '' }}">
<div class="container">
    <!-- Header with Logos -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding: 20px 0; border-bottom: 3px solid #005eb8;">
        <!-- Left: Site Logo -->
        <div style="flex: 0 0 auto;">
            @if($siteLogo)
                @php
                    $siteLogoMedia = $siteLogo;
                    // If logo is an ID (integer), load the Media model
                    if (is_int($siteLogoMedia) || is_string($siteLogoMedia)) {
                        $siteLogoMedia = \Awcodes\Curator\Models\Media::find($siteLogoMedia);
                    }
                @endphp
                @if($siteLogoMedia && $siteLogoMedia instanceof \Awcodes\Curator\Models\Media)
                    <img src="{{ $siteLogoMedia->url }}" alt="Site Logo" style="height: 80px; max-width: 200px; object-fit: contain;">
                @endif
            @endif
        </div>
        
        <!-- Right: Client Logo -->
        <div style="flex: 0 0 auto;">
            @if($visit->client && $visit->client->logo)
                @php
                    $clientLogo = $visit->client->logo;
                    // If logo is an ID (integer), load the Media model
                    if (is_int($clientLogo) || is_string($clientLogo)) {
                        $clientLogo = \Awcodes\Curator\Models\Media::find($clientLogo);
                    }
                @endphp
                @if($clientLogo && $clientLogo instanceof \Awcodes\Curator\Models\Media)
                    <img src="{{ $clientLogo->url }}" alt="{{ $visit->client->name }}" style="height: 80px; max-width: 200px; object-fit: contain;">
                @endif
            @endif
        </div>
    </div>

    <!-- Visit Information Table -->
    <div style="margin-bottom: 30px;">
        <h2 style="margin: 0 0 15px 0; font-size: 16px; font-weight: 700; color: #005eb8; text-transform: uppercase; letter-spacing: 1px; padding-bottom: 8px; border-bottom: 2px solid #005eb8;">
            {{ $formLanguage === 'ar' ? 'معلومات المراجعة الحالية' : 'Current Review Information' }}
        </h2>
        
        <table style="width: 100%; border-collapse: collapse; border: 2px solid #005eb8;">
            <tr>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f8fbff; font-weight: 600; width: 30%; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }};">
                    {{ $formLanguage === 'ar' ? 'إسم العلامة التجارية :' : 'Brand Name :' }}
                </td>
                <td style="padding: 10px; border: 1px solid #d0e4f7;">
                    {{ $visit->client->name ?? 'N/A' }}
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f8fbff; font-weight: 600; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }};">
                    {{ $formLanguage === 'ar' ? 'نوع الزيارة :' : 'Visit Type :' }}
                </td>
                <td style="padding: 10px; border: 1px solid #d0e4f7;">
                    {{ $visit->form ? $visit->form->getLocalizedTitle() : 'N/A' }}
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f8fbff; font-weight: 600; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }};">
                    {{ $formLanguage === 'ar' ? 'إسم المفتش :' : 'Inspector Name :' }}
                </td>
                <td style="padding: 10px; border: 1px solid #d0e4f7;">
                    {{ $visit->admin ? ($visit->admin->first_name . ' ' . $visit->admin->last_name) : 'N/A' }}
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f8fbff; font-weight: 600; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }};">
                    {{ $formLanguage === 'ar' ? 'تاريخ الزيارة :' : 'Visit Date :' }}
                </td>
                <td style="padding: 10px; border: 1px solid #d0e4f7;">
                    {{ $visit->check_in ? $visit->check_in->format('Y-m-d') : 'N/A' }}
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f8fbff; font-weight: 600; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }};">
                    {{ $formLanguage === 'ar' ? 'الفرع :' : 'Branch :' }}
                </td>
                <td style="padding: 10px; border: 1px solid #d0e4f7;">
                    {{ $visit->branch->name ?? 'N/A' }}
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f8fbff; font-weight: 600; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }};">
                    {{ $formLanguage === 'ar' ? 'النتيجة الكلية :' : 'Total Score :' }}
                </td>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: {{ $scoreColor === 'gray' ? '#9ca3af' : ($scoreColor === 'green' ? '#22c55e' : ($scoreColor === 'orange' ? '#f97316' : '#ef4444')) }}; color: white; font-weight: 700; font-size: 16px;">
                    {{ number_format($calculatedScore, 2) }}%
                </td>
            </tr>
            @if($visit->form && $visit->form->has_pass_fail)
            <tr>
                <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f8fbff; font-weight: 600; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }};">
                    {{ $formLanguage === 'ar' ? 'حالة النجاح/الفشل :' : 'Pass/Fail Status :' }}
                </td>
                <td style="padding: 10px; border: 1px solid #d0e4f7; font-weight: 600; color: {{ $passFailStatus === 'pass' ? '#22c55e' : '#ef4444' }};">
                    {{ $passFailStatus === 'pass' ? __('Pass') : __('Fail') }}
                </td>
            </tr>
            @endif
        </table>
    </div>

    <!-- Score Analysis Table -->
    @if($visit->status === 'completed' && !empty($scoreAnalysis))
    <div style="page-break-inside: avoid;">
        <h2 style="margin: 0 0 15px 0; font-size: 16px; font-weight: 700; color: #005eb8; text-transform: uppercase; letter-spacing: 1px; padding-bottom: 8px; border-bottom: 2px solid #005eb8;">
            {{ $formLanguage === 'ar' ? 'تحليل النتائج' : 'Score Analysis' }}
        </h2>
        <div style="margin-bottom: 30px;">
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #d0e4f7; background-color: #ffffff;">
                <thead>
                    <tr style="background-color: #f8fbff; border-bottom: 2px solid #005eb8;">
                        <th style="padding: 12px; border: 1px solid #d0e4f7; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }}; font-weight: 700; font-size: 12px; color: #005eb8; text-transform: uppercase;">
                            {{ $formLanguage === 'ar' ? 'اسم القسم' : 'Section Name' }}
                        </th>
                        <th style="padding: 12px; border: 1px solid #d0e4f7; text-align: center; font-weight: 700; font-size: 12px; color: #005eb8; text-transform: uppercase;">
                            {{ $formLanguage === 'ar' ? 'النتيجة' : 'Score' }}
                        </th>
                        <th style="padding: 12px; border: 1px solid #d0e4f7; text-align: center; font-weight: 700; font-size: 12px; color: #005eb8; text-transform: uppercase;">
                            {{ $formLanguage === 'ar' ? 'الخصم' : 'Deduction' }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($scoreAnalysis as $item)
                    <tr style="border-bottom: 1px solid #e0e0e0;">
                        <td style="padding: 10px; border: 1px solid #d0e4f7; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }}; font-size: 12px; color: #1a1a1a;">
                            {{ $item['section_name'] }}
                        </td>
                        <td style="padding: 10px; border: 1px solid #d0e4f7; text-align: center; font-size: 12px; font-weight: 600; color: white;
                            {{ $item['score'] >= 95 ? 'background-color: #9ca3af;' : 
                               ($item['score'] >= 90 ? 'background-color: #22c55e;' : 
                               ($item['score'] >= 80 ? 'background-color: #f97316;' : 
                               'background-color: #ef4444;')) }}">
                            {{ number_format($item['score'], 2) }}%
                        </td>
                        <td style="padding: 10px; border: 1px solid #d0e4f7; text-align: center; font-size: 12px; font-weight: 600; color: #1a1a1a;">
                            {{ number_format($item['deduction'] ?? 0, 2) }}%
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Color Guide Table - Always show when visit is completed -->
    @if($visit->status === 'completed')
    @php
        // Set locale for translations
        $originalLocale = app()->getLocale();
        app()->setLocale($formLanguage);
    @endphp
    <div style="page-break-inside: avoid; margin-top: 30px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #d0e4f7; background-color: #ffffff;">
            <thead>
                <tr style="background-color: #f8fbff; border-bottom: 2px solid #005eb8;">
                    <th colspan="2" style="padding: 12px; border: 1px solid #d0e4f7; text-align: center; font-weight: 700; font-size: 12px; color: #005eb8; text-transform: uppercase;">
                        {{ __('Color Guide') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr style="border-bottom: 1px solid #e0e0e0;">
                    <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #9ca3af; width: 50%;"></td>
                    <td style="padding: 10px; border: 1px solid #d0e4f7; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }}; font-size: 12px; font-weight: 600; color: #1a1a1a; width: 50%;">
                        95% - 100%
                    </td>
                </tr>
                <tr style="border-bottom: 1px solid #e0e0e0;">
                    <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #22c55e; width: 50%;"></td>
                    <td style="padding: 10px; border: 1px solid #d0e4f7; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }}; font-size: 12px; font-weight: 600; color: #1a1a1a; width: 50%;">
                        90% - 94%
                    </td>
                </tr>
                <tr style="border-bottom: 1px solid #e0e0e0;">
                    <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #f97316; width: 50%;"></td>
                    <td style="padding: 10px; border: 1px solid #d0e4f7; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }}; font-size: 12px; font-weight: 600; color: #1a1a1a; width: 50%;">
                        80% - 89%
                    </td>
                </tr>
                <tr style="border-bottom: 1px solid #e0e0e0;">
                    <td style="padding: 10px; border: 1px solid #d0e4f7; background-color: #ef4444; width: 50%;"></td>
                    <td style="padding: 10px; border: 1px solid #d0e4f7; text-align: {{ $formLanguage === 'ar' ? 'right' : 'left' }}; font-size: 12px; font-weight: 600; color: #1a1a1a; width: 50%;">
                        {{ __('Below 80%') }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    @php
        // Restore original locale
        app()->setLocale($originalLocale);
    @endphp
    @endif

    <!-- Visit Report Table - Fields/Options with Comments -->
    @php
        // Collect all fields/options that have comments (flat list)
        $commentedItems = [];
        
        foreach ($submissionData['sections'] ?? [] as $sectionData) {
            // Extract section title
            $sectionTitle = is_array($sectionData['title'] ?? null) 
                ? ($sectionData['title'][$formLanguage] ?? $sectionData['title']['en'] ?? 'Untitled Section')
                : ($sectionData['title'] ?? 'Untitled Section');
            
            // Check section-level fields
            foreach ($sectionData['fields'] ?? [] as $field) {
                if (isset($fieldComments[$field['id']]) && !empty($fieldComments[$field['id']])) {
                    $comments = $fieldComments[$field['id']];
                    $fieldLabel = is_array($field['label']) ? ($field['label'][$formLanguage] ?? $field['label']['en'] ?? '') : $field['label'];
                    
                    // Check if checklist or regular
                    $firstKey = array_key_first($comments);
                    if (is_string($firstKey) && str_starts_with($firstKey, 'option_')) {
                        // Checklist - add each option with comments
                        foreach ($comments as $optionKey => $optionComments) {
                            if (!empty($optionComments) && is_array($optionComments)) {
                                $optionIndex = str_replace('option_', '', $optionKey);
                                $option = $field['options'][$optionIndex] ?? [];
                                $optionLabel = is_array($option) && isset($option['label']) 
                                    ? (is_array($option['label']) ? ($option['label'][$formLanguage] ?? $option['label']['en'] ?? '') : $option['label'])
                                    : "Option {$optionIndex}";
                                
                                $commentedItems[] = [
                                    'section' => $sectionTitle,
                                    'subsection' => null,
                                    'label' => $fieldLabel . ' - ' . $optionLabel,
                                    'comments' => $optionComments
                                ];
                            }
                        }
                    } else {
                        // Regular field
                        $hasActual = false;
                        foreach ($comments as $c) {
                            if (is_array($c) && !empty($c)) {
                                $hasActual = true;
                                break;
                            }
                        }
                        if ($hasActual) {
                            $commentedItems[] = [
                                'section' => $sectionTitle,
                                'subsection' => null,
                                'label' => $fieldLabel,
                                'comments' => $comments
                            ];
                        }
                    }
                }
            }
            
            // Check all subsections (both regular and individual)
            foreach ($sectionData['subsections'] ?? [] as $subsectionData) {
                // Extract subsection title
                $subsectionTitle = is_array($subsectionData['title'] ?? null)
                    ? ($subsectionData['title'][$formLanguage] ?? $subsectionData['title']['en'] ?? 'Untitled Subsection')
                    : ($subsectionData['title'] ?? 'Untitled Subsection');
                
                foreach ($subsectionData['fields'] ?? [] as $field) {
                    if (isset($fieldComments[$field['id']]) && !empty($fieldComments[$field['id']])) {
                        $comments = $fieldComments[$field['id']];
                        $fieldLabel = is_array($field['label']) ? ($field['label'][$formLanguage] ?? $field['label']['en'] ?? '') : $field['label'];
                        
                        $firstKey = array_key_first($comments);
                        if (is_string($firstKey) && str_starts_with($firstKey, 'option_')) {
                            foreach ($comments as $optionKey => $optionComments) {
                                if (!empty($optionComments) && is_array($optionComments)) {
                                    $optionIndex = str_replace('option_', '', $optionKey);
                                    $option = $field['options'][$optionIndex] ?? [];
                                    $optionLabel = is_array($option) && isset($option['label']) 
                                        ? (is_array($option['label']) ? ($option['label'][$formLanguage] ?? $option['label']['en'] ?? '') : $option['label'])
                                        : "Option {$optionIndex}";
                                    
                                    $commentedItems[] = [
                                        'section' => $sectionTitle,
                                        'subsection' => $subsectionTitle,
                                        'label' => $fieldLabel . ' - ' . $optionLabel,
                                        'comments' => $optionComments
                                    ];
                                }
                            }
                        } else {
                            $hasActual = false;
                            foreach ($comments as $c) {
                                if (is_array($c) && !empty($c)) {
                                    $hasActual = true;
                                    break;
                                }
                            }
                            if ($hasActual) {
                                $commentedItems[] = [
                                    'section' => $sectionTitle,
                                    'subsection' => $subsectionTitle,
                                    'label' => $fieldLabel,
                                    'comments' => $comments
                                ];
                            }
                        }
                    }
                }
            }
        }
    @endphp
    
    @if(!empty($commentedItems))
    <div style="margin-bottom: 30px; page-break-before: auto;">
        <h2 style="margin: 0 0 20px 0; font-size: 16px; font-weight: 700; color: #005eb8; text-transform: uppercase; letter-spacing: 1px; padding-bottom: 8px; border-bottom: 2px solid #005eb8;">
            {{ $formLanguage === 'ar' ? 'تقرير الزيارة' : 'Visit Report' }}
        </h2>
        
        @foreach($commentedItems as $item)
            @php
                // Get field color - handle null, empty string, or missing color
                $rawColor = $item['color'] ?? null;
                $hasFieldColor = !empty($rawColor) && is_string($rawColor);
                
                if ($hasFieldColor) {
                    // Ensure color has # prefix
                    $fieldColor = (strpos($rawColor, '#') === 0) ? $rawColor : '#' . $rawColor;
                    
                    // Extract RGB values for field color
                    $hex = str_replace('#', '', $fieldColor);
                    if (strlen($hex) == 3) {
                        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
                    }
                    // Validate hex is 6 characters
                    if (strlen($hex) == 6 && ctype_xdigit($hex)) {
                        $r = hexdec(substr($hex, 0, 2));
                        $g = hexdec(substr($hex, 2, 2));
                        $b = hexdec(substr($hex, 4, 2));
                    } else {
                        // Invalid color, treat as no color
                        $hasFieldColor = false;
                        $fieldColor = '#005eb8'; // For text color only
                        $r = 0; $g = 94; $b = 184;
                    }
                } else {
                    // No field color - use default blue only for text/border, not background
                    $fieldColor = '#005eb8';
                    $r = 0; $g = 94; $b = 184;
                }
                
                // Build question card style - only apply background if field has color
                if ($hasFieldColor) {
                    // Calculate blended color: 50% field color + 50% white (simulates 0.5 opacity)
                    $blendedR = round($r * 0.5 + 255 * 0.5);
                    $blendedG = round($g * 0.5 + 255 * 0.5);
                    $blendedB = round($b * 0.5 + 255 * 0.5);
                    $cardBgRgba = 'rgb(' . $blendedR . ', ' . $blendedG . ', ' . $blendedB . ')';
                } else {
                    $cardBgRgba = 'rgb(255, 255, 255)'; // White for comments too
                }
                
                // Build table style for question card
                $tableStyle = 'width: 100%; margin-bottom: 15px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); background-color: ' . $cardBgRgba . ';';
                if ($formLanguage === 'ar') {
                    $tableStyle .= ' border-right: 3px solid ' . htmlspecialchars($fieldColor) . ';';
                } else {
                    $tableStyle .= ' border-left: 3px solid ' . htmlspecialchars($fieldColor) . ';';
                }
            @endphp
            {{-- Question Card with field color background as table --}}
            <table cellpadding="10" cellspacing="0" style="{{ $tableStyle }}">
                <tr>
                    <td>
                        {{-- Question Label with Section Name --}}
                        <div style="font-weight: 700; color: #1f2937; margin-bottom: 12px; font-size: 11pt;">
                            @if(!empty($item['section']))
                                <div style="font-weight: 800; color: #000000; margin-bottom: 2px; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px;">{{ $item['section'] }}</div>
                            @endif
                            <div>{{ $item['label'] }}</div>
                        </div>
                
                {{-- Comments (same background color as question card) --}}
                @foreach($item['comments'] as $comment)
                    @if(is_array($comment) && !empty($comment) && !(isset($comment['commenter_type']) && str_contains($comment['commenter_type'], 'Manager')))
                    <table cellpadding="15" cellspacing="0" style="width: 100%; margin-top: 12px; {{ $formLanguage === 'ar' ? 'margin-right' : 'margin-left' }}: 20px; border-top: none !important; {{ $formLanguage === 'ar' ? 'border-right' : 'border-left' }}: 3px solid {{ $fieldColor }} !important; {{ $formLanguage === 'ar' ? 'border-left: none;' : 'border-right: none;' }} border-bottom: none !important; border-radius: 6px; background-color: {{ $cardBgRgba }} !important;">
                        <tr>
                            <td>
                                <div style="font-size: 11px; color: #005eb8 !important; margin-bottom: 5px; font-weight: 700;">
                                    <strong>{{ (isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin') ? ($formLanguage === 'ar' ? 'المفتش' : 'Admin') : ($formLanguage === 'ar' ? 'العميل' : 'Client') }}</strong>
                                </div>
                                <div style="font-size: 12px; color: #005eb8; line-height: 1.5;">
                                    {{ $comment['text'] ?? '' }}
                                </div>
                                @if(!empty($comment['attachments']))
                                    <div style="margin-top: 8px;">
                                        @foreach($comment['attachments'] as $attachment)
                                            <a href="{{ url('storage/' . ($attachment['file_path'] ?? '')) }}" style="color: #005eb8 !important; text-decoration: none; font-size: 9pt; font-weight: 600; margin-right: 8px;">
                                                {{ $attachment['file_name'] ?? __('Attachment') }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    </table>
                    @endif
                @endforeach
                    </td>
                </tr>
            </table> {{-- Close question card table --}}
        @endforeach
    </div>
    @endif

</div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
