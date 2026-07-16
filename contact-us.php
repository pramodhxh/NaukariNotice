<?php
$staticPageTitle='Contact Us';
$staticPageIcon='✉️';
$staticPageDescription='Contact NaukariNotice for corrections, feedback, copyright concerns, or general enquiries';
$staticPageSections=[['heading'=>'Contact Email','paragraphs'=>['This page uses the CONTACT_EMAIL constant from includes/config.php. Add your real monitored email before publishing.'],'bullets'=>[]],['heading'=>'What to Include','paragraphs'=>['Include the page URL, job title, a clear description of the issue, and the supporting official source.'],'bullets'=>['Correction request','Broken link','Copyright concern','General feedback']]];

if (!defined('CONTACT_EMAIL')) define('CONTACT_EMAIL','');
if (CONTACT_EMAIL !== '') $staticPageSections[]=['heading'=>'Email','paragraphs'=>['Email us at: '.CONTACT_EMAIL],'bullets'=>[]];

include __DIR__ . '/includes/static-page-template.php';
