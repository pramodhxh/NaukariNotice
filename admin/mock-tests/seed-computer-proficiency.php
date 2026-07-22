<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$pageTitle = 'Computer Proficiency Mock Test Seeder';
$slug = 'computer-proficiency-bilingual-mock-test-100';
$message = '';

function mtSeedAdd(array &$bank, string $question, string $correct, array $wrong, string $explanation, string $difficulty = 'medium'): void
{
    $options = array_merge([$correct], $wrong);
    shuffle($options);
    $bank[] = [
        'question' => $question,
        'options' => $options,
        'correct' => array_search($correct, $options, true),
        'explanation' => $explanation,
        'difficulty' => $difficulty,
    ];
}

function mtSeedBank(): array
{
    $bank = [];

    $abbr = [
        ['CPU','Central Processing Unit / सेंट्रल प्रोसेसिंग यूनिट'],['RAM','Random Access Memory / रैंडम एक्सेस मेमोरी'],['ROM','Read Only Memory / रीड ओनली मेमोरी'],['USB','Universal Serial Bus / यूनिवर्सल सीरियल बस'],['GUI','Graphical User Interface / ग्राफिकल यूज़र इंटरफेस'],['OS','Operating System / ऑपरेटिंग सिस्टम'],['BIOS','Basic Input Output System / बेसिक इनपुट आउटपुट सिस्टम'],['PDF','Portable Document Format / पोर्टेबल डॉक्यूमेंट फॉर्मेट'],['HTML','HyperText Markup Language / हाइपरटेक्स्ट मार्कअप लैंग्वेज'],['HTTP','HyperText Transfer Protocol / हाइपरटेक्स्ट ट्रांसफर प्रोटोकॉल'],['HTTPS','HyperText Transfer Protocol Secure / हाइपरटेक्स्ट ट्रांसफर प्रोटोकॉल सिक्योर'],['URL','Uniform Resource Locator / यूनिफॉर्म रिसोर्स लोकेटर'],['LAN','Local Area Network / लोकल एरिया नेटवर्क'],['WAN','Wide Area Network / वाइड एरिया नेटवर्क'],['IP','Internet Protocol / इंटरनेट प्रोटोकॉल'],['DNS','Domain Name System / डोमेन नेम सिस्टम'],['ISP','Internet Service Provider / इंटरनेट सर्विस प्रोवाइडर'],['VPN','Virtual Private Network / वर्चुअल प्राइवेट नेटवर्क'],['SMTP','Simple Mail Transfer Protocol / सिंपल मेल ट्रांसफर प्रोटोकॉल'],['FTP','File Transfer Protocol / फाइल ट्रांसफर प्रोटोकॉल'],['OCR','Optical Character Recognition / ऑप्टिकल कैरेक्टर रिकग्निशन'],['ALU','Arithmetic Logic Unit / अरिथमेटिक लॉजिक यूनिट'],['HDD','Hard Disk Drive / हार्ड डिस्क ड्राइव'],['SSD','Solid State Drive / सॉलिड स्टेट ड्राइव'],['AI','Artificial Intelligence / आर्टिफिशियल इंटेलिजेंस']
    ];
    $abbrWrong = ['Automatic Input Unit / ऑटोमैटिक इनपुट यूनिट','Central Utility Program / सेंट्रल यूटिलिटी प्रोग्राम','Digital Access Service / डिजिटल एक्सेस सर्विस'];
    foreach ($abbr as [$short,$full]) {
        mtSeedAdd($bank, "$short stands for what?\n$short का पूर्ण रूप क्या है?", $full, $abbrWrong, "$short stands for $full.\n$short का पूर्ण रूप $full है।", 'easy');
    }

    $shortcuts = [
        ['Ctrl+C','Copy selected content / चयनित सामग्री कॉपी करना'],['Ctrl+V','Paste copied content / कॉपी की गई सामग्री पेस्ट करना'],['Ctrl+X','Cut selected content / चयनित सामग्री काटना'],['Ctrl+Z','Undo the last action / अंतिम क्रिया पूर्ववत करना'],['Ctrl+Y','Redo the last undone action / पूर्ववत क्रिया को दोबारा करना'],['Ctrl+A','Select all / सब चुनना'],['Ctrl+S','Save the current file / वर्तमान फाइल सेव करना'],['Ctrl+P','Open the print dialog / प्रिंट डायलॉग खोलना'],['Ctrl+F','Find text or content / टेक्स्ट या सामग्री खोजना'],['Ctrl+N','Create a new document or window / नया दस्तावेज़ या विंडो बनाना'],['Ctrl+O','Open an existing file / मौजूदा फाइल खोलना'],['Alt+F4','Close the active window / सक्रिय विंडो बंद करना'],['F2','Rename a selected file or folder / चयनित फाइल या फोल्डर का नाम बदलना'],['F5','Refresh the current window or webpage / वर्तमान विंडो या वेबपेज रिफ्रेश करना'],['Win+E','Open File Explorer / फाइल एक्सप्लोरर खोलना'],['Win+D','Show or hide the desktop / डेस्कटॉप दिखाना या छिपाना'],['Ctrl+B','Apply bold formatting / बोल्ड फॉर्मेटिंग लगाना'],['Ctrl+I','Apply italic formatting / इटैलिक फॉर्मेटिंग लगाना'],['Ctrl+U','Apply underline formatting / अंडरलाइन फॉर्मेटिंग लगाना'],['Ctrl+Shift+Esc','Open Task Manager / टास्क मैनेजर खोलना']
    ];
    $shortcutWrong = ['Delete permanently / स्थायी रूप से हटाना','Restart the computer / कंप्यूटर रीस्टार्ट करना','Open Control Panel / कंट्रोल पैनल खोलना'];
    foreach ($shortcuts as [$key,$action]) {
        mtSeedAdd($bank, "What is the function of $key?\n$key का कार्य क्या है?", $action, $shortcutWrong, "$key is commonly used to $action.\n$key का सामान्य उपयोग $action के लिए होता है।", 'easy');
    }

    $concepts = [
        ['Which component is called the brain of a computer? / कंप्यूटर का मस्तिष्क किसे कहा जाता है?','CPU / सीपीयू',['Monitor / मॉनिटर','Keyboard / कीबोर्ड','Printer / प्रिंटर'],'The CPU executes instructions and controls computer operations. / CPU निर्देशों को निष्पादित करता है और कंप्यूटर के कार्य नियंत्रित करता है।'],
        ['Which memory loses data when power is switched off? / बिजली बंद होने पर कौन-सी मेमोरी डेटा खो देती है?','RAM / रैम',['ROM / रोम','SSD / एसएसडी','DVD / डीवीडी'],'RAM is volatile memory. / RAM वोलाटाइल मेमोरी है।'],
        ['Which memory generally stores permanent startup instructions? / स्थायी स्टार्टअप निर्देश सामान्यतः किस मेमोरी में रहते हैं?','ROM / रोम',['RAM / रैम','Cache / कैश','Register / रजिस्टर'],'ROM stores firmware and permanent instructions. / ROM में फर्मवेयर और स्थायी निर्देश रहते हैं।'],
        ['Which device is mainly used to type text? / टेक्स्ट टाइप करने के लिए मुख्यतः किस उपकरण का उपयोग होता है?','Keyboard / कीबोर्ड',['Monitor / मॉनिटर','Speaker / स्पीकर','Projector / प्रोजेक्टर'],'A keyboard is an input device used for typing. / कीबोर्ड टाइपिंग के लिए उपयोग होने वाला इनपुट डिवाइस है।'],
        ['Which device displays visual output? / दृश्य आउटपुट कौन-सा उपकरण दिखाता है?','Monitor / मॉनिटर',['Mouse / माउस','Scanner / स्कैनर','Microphone / माइक्रोफोन'],'A monitor displays processed visual information. / मॉनिटर संसाधित दृश्य जानकारी दिखाता है।'],
        ['Which device converts paper documents into digital images? / कागजी दस्तावेज़ को डिजिटल इमेज में कौन बदलता है?','Scanner / स्कैनर',['Printer / प्रिंटर','Speaker / स्पीकर','Router / राउटर'],'A scanner captures paper documents digitally. / स्कैनर कागजी दस्तावेज़ को डिजिटल रूप में कैप्चर करता है।'],
        ['Which device produces a hard copy? / हार्ड कॉपी कौन-सा उपकरण बनाता है?','Printer / प्रिंटर',['Monitor / मॉनिटर','Keyboard / कीबोर्ड','Webcam / वेबकैम'],'A printer produces output on paper. / प्रिंटर कागज पर आउटपुट देता है।'],
        ['Which storage device has no moving mechanical parts? / किस स्टोरेज डिवाइस में चलने वाले यांत्रिक भाग नहीं होते?','SSD / एसएसडी',['HDD / एचडीडी','DVD / डीवीडी','Floppy Disk / फ्लॉपी डिस्क'],'An SSD uses flash memory and has no moving parts. / SSD फ्लैश मेमोरी उपयोग करता है और इसमें चलने वाले भाग नहीं होते।'],
        ['What is the smallest unit of digital data? / डिजिटल डेटा की सबसे छोटी इकाई क्या है?','Bit / बिट',['Byte / बाइट','Kilobyte / किलोबाइट','Megabyte / मेगाबाइट'],'A bit can hold either 0 or 1. / एक बिट का मान 0 या 1 होता है।'],
        ['How many bits are in one byte? / एक बाइट में कितने बिट होते हैं?','8',['4','16','32'],'One byte equals eight bits. / एक बाइट आठ बिट के बराबर होता है।'],
        ['Which software manages hardware and applications? / हार्डवेयर और एप्लिकेशन का प्रबंधन कौन करता है?','Operating System / ऑपरेटिंग सिस्टम',['Word Processor / वर्ड प्रोसेसर','Browser / ब्राउज़र','Media Player / मीडिया प्लेयर'],'The operating system manages resources and applications. / ऑपरेटिंग सिस्टम संसाधनों और एप्लिकेशन का प्रबंधन करता है।'],
        ['What is the purpose of the Recycle Bin? / Recycle Bin का उद्देश्य क्या है?','Temporarily store deleted files / हटाई गई फाइलें अस्थायी रूप से रखना',['Increase RAM / RAM बढ़ाना','Scan viruses / वायरस स्कैन करना','Install drivers / ड्राइवर इंस्टॉल करना'],'Deleted files can usually be restored from the Recycle Bin before permanent deletion. / स्थायी रूप से हटाने से पहले फाइलें Recycle Bin से वापस लाई जा सकती हैं।'],
        ['Which key is commonly used to delete the character to the left of the cursor? / कर्सर के बाईं ओर का अक्षर हटाने के लिए कौन-सी कुंजी उपयोग होती है?','Backspace / बैकस्पेस',['Enter / एंटर','Shift / शिफ्ट','Tab / टैब'],'Backspace removes the character to the left. / बैकस्पेस बाईं ओर का अक्षर हटाता है।'],
        ['Which key moves the cursor to the next field in a form? / फॉर्म में अगले फील्ड पर जाने के लिए कौन-सी कुंजी उपयोग होती है?','Tab / टैब',['Caps Lock / कैप्स लॉक','Esc / एस्केप','Print Screen / प्रिंट स्क्रीन'],'Tab moves focus to the next field. / Tab फोकस को अगले फील्ड पर ले जाती है।'],
        ['Which key captures a screenshot of the screen in many systems? / कई सिस्टम में स्क्रीनशॉट लेने के लिए कौन-सी कुंजी उपयोग होती है?','Print Screen / प्रिंट स्क्रीन',['Scroll Lock / स्क्रॉल लॉक','Pause / पॉज़','Num Lock / नम लॉक'],'Print Screen captures the screen image. / Print Screen स्क्रीन की छवि कैप्चर करती है।']
    ];
    foreach ($concepts as [$q,$c,$w,$e]) mtSeedAdd($bank,$q,$c,$w,$e,'easy');

    $office = [
        ['Which application is primarily used for word processing? / वर्ड प्रोसेसिंग के लिए मुख्यतः कौन-सा एप्लिकेशन उपयोग होता है?','Microsoft Word / माइक्रोसॉफ्ट वर्ड',['Microsoft Excel / माइक्रोसॉफ्ट एक्सेल','Microsoft PowerPoint / माइक्रोसॉफ्ट पावरपॉइंट','Microsoft Access / माइक्रोसॉफ्ट एक्सेस'],'Microsoft Word is used to create and edit text documents. / Microsoft Word टेक्स्ट दस्तावेज़ बनाने और संपादित करने के लिए उपयोग होता है।'],
        ['Which application is primarily used for spreadsheets? / स्प्रेडशीट के लिए मुख्यतः कौन-सा एप्लिकेशन उपयोग होता है?','Microsoft Excel / माइक्रोसॉफ्ट एक्सेल',['Microsoft Word / माइक्रोसॉफ्ट वर्ड','Paint / पेंट','Notepad / नोटपैड'],'Excel organizes data in rows and columns and performs calculations. / Excel पंक्तियों और स्तंभों में डेटा व्यवस्थित करता है और गणना करता है।'],
        ['Which application is used to create presentations? / प्रेजेंटेशन बनाने के लिए कौन-सा एप्लिकेशन उपयोग होता है?','Microsoft PowerPoint / माइक्रोसॉफ्ट पावरपॉइंट',['Microsoft Excel / माइक्रोसॉफ्ट एक्सेल','Notepad / नोटपैड','Calculator / कैलकुलेटर'],'PowerPoint is used to create slide presentations. / PowerPoint स्लाइड प्रेजेंटेशन बनाने के लिए उपयोग होता है।'],
        ['In Excel, a formula normally begins with which symbol? / Excel में फॉर्मूला सामान्यतः किस चिन्ह से शुरू होता है?','=',['#','@','&'],'Excel formulas begin with an equals sign. / Excel के फॉर्मूले बराबर (=) चिन्ह से शुरू होते हैं।'],
        ['What is the intersection of a row and column in Excel called? / Excel में पंक्ति और स्तंभ के प्रतिच्छेद को क्या कहते हैं?','Cell / सेल',['Sheet / शीट','Range / रेंज','Workbook / वर्कबुक'],'The intersection of a row and column is a cell. / पंक्ति और स्तंभ का प्रतिच्छेद सेल कहलाता है।'],
        ['Which Excel function adds numbers? / Excel में संख्याएँ जोड़ने के लिए कौन-सा फंक्शन उपयोग होता है?','SUM',['COUNT','MAX','IF'],'SUM calculates the total of selected numbers. / SUM चयनित संख्याओं का योग निकालता है।'],
        ['Which Excel function returns the average? / Excel में औसत निकालने के लिए कौन-सा फंक्शन उपयोग होता है?','AVERAGE',['SUM','MIN','ROUND'],'AVERAGE calculates the arithmetic mean. / AVERAGE अंकगणितीय औसत निकालता है।'],
        ['A collection of worksheets in Excel is called what? / Excel में वर्कशीट के संग्रह को क्या कहते हैं?','Workbook / वर्कबुक',['Document / डॉक्यूमेंट','Slide / स्लाइड','Database / डेटाबेस'],'An Excel file containing worksheets is a workbook. / वर्कशीट वाली Excel फाइल वर्कबुक कहलाती है।'],
        ['Which view starts a PowerPoint presentation from the beginning? / PowerPoint प्रेजेंटेशन शुरू से चलाने के लिए कौन-सी कुंजी उपयोग होती है?','F5',['F2','F7','F12'],'F5 starts the slide show from the first slide. / F5 स्लाइड शो को पहली स्लाइड से शुरू करती है।'],
        ['Which feature checks spelling mistakes in a document? / दस्तावेज़ में वर्तनी की गलतियाँ कौन-सा फीचर जांचता है?','Spell Check / स्पेल चेक',['Mail Merge / मेल मर्ज','Track Changes / ट्रैक चेंजेज','WordArt / वर्डआर्ट'],'Spell Check identifies possible spelling errors. / Spell Check संभावित वर्तनी त्रुटियों की पहचान करता है।'],
        ['Which Word feature creates many personalized letters from one template? / एक टेम्पलेट से कई व्यक्तिगत पत्र बनाने के लिए Word का कौन-सा फीचर उपयोग होता है?','Mail Merge / मेल मर्ज',['AutoCorrect / ऑटोकरेक्ट','Find and Replace / फाइंड एंड रिप्लेस','Page Break / पेज ब्रेक'],'Mail Merge combines a main document with recipient data. / Mail Merge मुख्य दस्तावेज़ को प्राप्तकर्ता डेटा से जोड़ता है।'],
        ['Which alignment makes text even on both left and right margins? / कौन-सा अलाइनमेंट टेक्स्ट को दोनों किनारों पर समान बनाता है?','Justify / जस्टिफाई',['Left / लेफ्ट','Center / सेंटर','Right / राइट'],'Justify aligns text evenly along both margins. / Justify टेक्स्ट को दोनों मार्जिन पर समान रूप से संरेखित करता है।'],
        ['Which file extension is commonly used for modern Word documents? / आधुनिक Word दस्तावेज़ों के लिए सामान्य एक्सटेंशन क्या है?','.docx',['.xlsx','.pptx','.exe'],'.docx is the standard modern Word document format. / .docx आधुनिक Word दस्तावेज़ का मानक फॉर्मेट है।'],
        ['Which file extension is commonly used for modern Excel workbooks? / आधुनिक Excel वर्कबुक का सामान्य एक्सटेंशन क्या है?','.xlsx',['.docx','.pptx','.txt'],'.xlsx is the standard modern Excel workbook format. / .xlsx आधुनिक Excel वर्कबुक का मानक फॉर्मेट है।'],
        ['Which file extension is commonly used for modern PowerPoint presentations? / आधुनिक PowerPoint प्रेजेंटेशन का सामान्य एक्सटेंशन क्या है?','.pptx',['.xlsx','.docx','.csv'],'.pptx is the standard modern PowerPoint format. / .pptx आधुनिक PowerPoint का मानक फॉर्मेट है।']
    ];
    foreach ($office as [$q,$c,$w,$e]) mtSeedAdd($bank,$q,$c,$w,$e,'medium');

    $net = [
        ['Which device connects different networks and forwards packets? / अलग-अलग नेटवर्क को जोड़कर पैकेट आगे भेजने वाला उपकरण कौन-सा है?','Router / राउटर',['Keyboard / कीबोर्ड','Scanner / स्कैनर','Plotter / प्लॉटर'],'A router forwards traffic between networks. / राउटर नेटवर्कों के बीच ट्रैफिक आगे भेजता है।'],
        ['Which device connects computers within a LAN? / LAN में कंप्यूटरों को जोड़ने के लिए कौन-सा उपकरण उपयोग होता है?','Switch / स्विच',['Printer / प्रिंटर','Projector / प्रोजेक्टर','UPS / यूपीएस'],'A switch connects devices in a local network. / स्विच स्थानीय नेटवर्क में उपकरणों को जोड़ता है।'],
        ['What does a web browser do? / वेब ब्राउज़र क्या करता है?','Access and display websites / वेबसाइट खोलता और दिखाता है',['Create hardware / हार्डवेयर बनाता है','Print documents only / केवल दस्तावेज़ प्रिंट करता है','Format disks only / केवल डिस्क फॉर्मेट करता है'],'A browser retrieves and displays web content. / ब्राउज़र वेब सामग्री प्राप्त करके प्रदर्शित करता है।'],
        ['Which of these is a web browser? / इनमें से कौन-सा वेब ब्राउज़र है?','Google Chrome / गूगल क्रोम',['Microsoft Excel / माइक्रोसॉफ्ट एक्सेल','Adobe Photoshop / एडोबी फोटोशॉप','VLC Player / वीएलसी प्लेयर'],'Google Chrome is a web browser. / Google Chrome एक वेब ब्राउज़र है।'],
        ['What is email mainly used for? / ईमेल का मुख्य उपयोग क्या है?','Sending electronic messages / इलेक्ट्रॉनिक संदेश भेजना',['Increasing CPU speed / CPU गति बढ़ाना','Formatting hard disks / हार्ड डिस्क फॉर्मेट करना','Scanning paper / कागज स्कैन करना'],'Email sends messages and attachments electronically. / ईमेल संदेश और अटैचमेंट इलेक्ट्रॉनिक रूप से भेजता है।'],
        ['Which field hides recipient addresses from other recipients? / कौन-सा ईमेल फील्ड प्राप्तकर्ताओं के पते दूसरों से छिपाता है?','BCC',['CC','Subject','Reply-To'],'BCC sends a copy without revealing recipient addresses to others. / BCC अन्य प्राप्तकर्ताओं से पते छिपाकर कॉपी भेजता है।'],
        ['What is phishing? / फिशिंग क्या है?','A fraudulent attempt to steal sensitive information / संवेदनशील जानकारी चुराने का धोखाधड़ी प्रयास',['A method of printing / प्रिंटिंग की विधि','A file compression technique / फाइल संपीड़न तकनीक','A spreadsheet function / स्प्रेडशीट फंक्शन'],'Phishing uses deceptive messages or sites to steal credentials or financial data. / फिशिंग धोखाधड़ी वाले संदेश या साइट से लॉगिन या वित्तीय जानकारी चुराने का प्रयास है।'],
        ['What is malware? / मैलवेयर क्या है?','Malicious software / हानिकारक सॉफ्टवेयर',['Office software / ऑफिस सॉफ्टवेयर','Backup hardware / बैकअप हार्डवेयर','Search engine / सर्च इंजन'],'Malware is software designed to damage, disrupt, or steal data. / मैलवेयर डेटा को नुकसान पहुँचाने, बाधित करने या चुराने के लिए बनाया गया सॉफ्टवेयर है।'],
        ['Which malware can spread by copying itself across networks? / कौन-सा मैलवेयर स्वयं की प्रतिलिपि बनाकर नेटवर्क में फैल सकता है?','Worm / वर्म',['Spreadsheet / स्प्रेडशीट','Driver / ड्राइवर','Cookie / कुकी'],'A worm can self-replicate and spread without attaching to another file. / वर्म स्वयं की प्रतिलिपि बनाकर बिना किसी अन्य फाइल से जुड़े फैल सकता है।'],
        ['What is ransomware? / रैनसमवेयर क्या है?','Malware that locks or encrypts data and demands payment / डेटा लॉक या एन्क्रिप्ट कर भुगतान मांगने वाला मैलवेयर',['A browser extension / ब्राउज़र एक्सटेंशन','A backup method / बैकअप विधि','A printer driver / प्रिंटर ड्राइवर'],'Ransomware denies access to data and demands a ransom. / रैनसमवेयर डेटा तक पहुँच रोककर फिरौती मांगता है।'],
        ['What is a firewall used for? / फायरवॉल का उपयोग किस लिए होता है?','Filter and control network traffic / नेटवर्क ट्रैफिक फिल्टर और नियंत्रित करना',['Increase monitor brightness / मॉनिटर की चमक बढ़ाना','Edit photos / फोटो संपादित करना','Print faster / तेज प्रिंट करना'],'A firewall permits or blocks traffic according to security rules. / फायरवॉल सुरक्षा नियमों के अनुसार ट्रैफिक को अनुमति या रोकता है।'],
        ['Which password is strongest? / इनमें से सबसे मजबूत पासवर्ड कौन-सा है?','N@uKri#2026!xQ',['12345678','password','pramod123'],'A strong password is long and mixes uppercase, lowercase, numbers, and symbols. / मजबूत पासवर्ड लंबा होता है और बड़े-छोटे अक्षर, अंक व चिन्ह मिलाता है।'],
        ['What does two-factor authentication add? / टू-फैक्टर ऑथेंटिकेशन क्या जोड़ता है?','A second verification step / दूसरा सत्यापन चरण',['A second monitor / दूसरा मॉनिटर','More storage / अधिक स्टोरेज','Faster internet / तेज इंटरनेट'],'Two-factor authentication requires another proof in addition to the password. / इसमें पासवर्ड के साथ एक अतिरिक्त प्रमाण आवश्यक होता है।'],
        ['What is cloud storage? / क्लाउड स्टोरेज क्या है?','Data stored on remote internet-connected servers / इंटरनेट से जुड़े दूरस्थ सर्वरों पर संग्रहीत डेटा',['Data only in RAM / केवल RAM में डेटा','Data only on paper / केवल कागज पर डेटा','Data inside keyboard / कीबोर्ड के अंदर डेटा'],'Cloud storage keeps data on provider servers accessible through the internet. / क्लाउड स्टोरेज में डेटा प्रदाता के सर्वरों पर रहता है और इंटरनेट से उपलब्ध होता है।'],
        ['What is a backup? / बैकअप क्या है?','A separate copy of data for recovery / पुनर्प्राप्ति के लिए डेटा की अलग प्रति',['A virus scan / वायरस स्कैन','A screen theme / स्क्रीन थीम','A keyboard layout / कीबोर्ड लेआउट'],'A backup helps restore data after loss, damage, or attack. / बैकअप डेटा खोने, खराब होने या हमले के बाद उसे वापस पाने में मदद करता है।'],
        ['What does DNS translate? / DNS क्या अनुवाद करता है?','Domain names into IP addresses / डोमेन नाम को IP पते में',['Images into text / इमेज को टेक्स्ट में','Audio into video / ऑडियो को वीडियो में','Files into folders / फाइल को फोल्डर में'],'DNS maps human-readable domain names to IP addresses. / DNS पढ़ने योग्य डोमेन नाम को IP पते से मैप करता है।'],
        ['Which protocol secures web communication using encryption? / कौन-सा प्रोटोकॉल वेब संचार को एन्क्रिप्शन से सुरक्षित करता है?','HTTPS',['HTTP','FTP','SMTP'],'HTTPS encrypts traffic between the browser and web server. / HTTPS ब्राउज़र और वेब सर्वर के बीच ट्रैफिक एन्क्रिप्ट करता है।'],
        ['What is an IP address used for? / IP पता किस लिए उपयोग होता है?','Identify a device on a network / नेटवर्क पर डिवाइस की पहचान',['Measure screen size / स्क्रीन आकार मापना','Set font style / फॉन्ट शैली तय करना','Control printer ink / प्रिंटर इंक नियंत्रित करना'],'An IP address identifies and locates a device on an IP network. / IP पता IP नेटवर्क पर डिवाइस की पहचान और स्थान निर्धारित करता है।'],
        ['Which network covers a small area such as an office? / कार्यालय जैसे छोटे क्षेत्र को कौन-सा नेटवर्क कवर करता है?','LAN',['WAN','MAN','Internet'],'A LAN covers a limited local area. / LAN सीमित स्थानीय क्षेत्र को कवर करता है।'],
        ['Which network may span cities, countries, or continents? / कौन-सा नेटवर्क शहरों, देशों या महाद्वीपों तक फैल सकता है?','WAN',['LAN','PAN','USB'],'A WAN covers a large geographical area. / WAN बड़े भौगोलिक क्षेत्र को कवर करता है।'],
        ['What is spam email? / स्पैम ईमेल क्या है?','Unwanted bulk email / अवांछित सामूहिक ईमेल',['A saved draft / सेव किया गया ड्राफ्ट','An encrypted backup / एन्क्रिप्टेड बैकअप','A printer message / प्रिंटर संदेश'],'Spam is unsolicited bulk electronic mail. / स्पैम बिना मांगे भेजा गया सामूहिक ईमेल है।'],
        ['What is the safest action for an unexpected suspicious attachment? / अनपेक्षित संदिग्ध अटैचमेंट के साथ सबसे सुरक्षित कार्रवाई क्या है?','Do not open it; verify the sender / न खोलें और प्रेषक की पुष्टि करें',['Open immediately / तुरंत खोलें','Forward to everyone / सभी को भेजें','Disable antivirus / एंटीवायरस बंद करें'],'Suspicious attachments may contain malware, so verify before opening. / संदिग्ध अटैचमेंट में मैलवेयर हो सकता है, इसलिए खोलने से पहले पुष्टि करें।'],
        ['What does antivirus software primarily do? / एंटीवायरस सॉफ्टवेयर मुख्यतः क्या करता है?','Detect and remove malicious software / हानिकारक सॉफ्टवेयर पहचानना और हटाना',['Create presentations / प्रेजेंटेशन बनाना','Increase disk capacity / डिस्क क्षमता बढ़ाना','Replace the operating system / ऑपरेटिंग सिस्टम बदलना'],'Antivirus scans for known or suspicious malicious software. / एंटीवायरस ज्ञात या संदिग्ध हानिकारक सॉफ्टवेयर को स्कैन करता है।'],
        ['Why should software updates be installed? / सॉफ्टवेयर अपडेट क्यों इंस्टॉल करने चाहिए?','To fix bugs and security vulnerabilities / बग और सुरक्षा कमजोरियाँ ठीक करने के लिए',['To reduce RAM physically / RAM को भौतिक रूप से घटाने के लिए','To delete all files / सभी फाइलें हटाने के लिए','To damage drivers / ड्राइवर खराब करने के लिए'],'Updates often include reliability and security fixes. / अपडेट में अक्सर स्थिरता और सुरक्षा सुधार शामिल होते हैं।'],
        ['What is a search engine used for? / सर्च इंजन का उपयोग किस लिए होता है?','Find information on the web / वेब पर जानकारी खोजना',['Edit spreadsheets / स्प्रेडशीट संपादित करना','Install RAM / RAM इंस्टॉल करना','Scan documents / दस्तावेज़ स्कैन करना'],'A search engine indexes web pages and helps users find information. / सर्च इंजन वेब पेजों को इंडेक्स कर जानकारी खोजने में मदद करता है।']
    ];
    foreach ($net as [$q,$c,$w,$e]) mtSeedAdd($bank,$q,$c,$w,$e,'medium');

    return array_slice($bank, 0, 100);
}

$tableCheck = $conn->query("SHOW TABLES LIKE 'mock_tests'");
$ready = $tableCheck && $tableCheck->num_rows > 0;

$existingId = 0;
if ($ready) {
    $check = $conn->prepare('SELECT id FROM mock_tests WHERE slug=? LIMIT 1');
    $check->bind_param('s', $slug);
    $check->execute();
    $existingId = (int)($check->get_result()->fetch_assoc()['id'] ?? 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    if ($existingId > 0) {
        header('Location: edit-test.php?id=' . $existingId);
        exit;
    }

    $bank = mtSeedBank();
    if (count($bank) !== 100) {
        $message = 'Question bank generation failed. Expected 100 questions, found ' . count($bank) . '.';
    } else {
        $conn->begin_transaction();
        try {
            $categorySlug = 'computer-proficiency';
            $categoryName = 'Computer Proficiency';
            $cat = $conn->prepare('INSERT INTO mock_test_categories(name,slug,status) VALUES(?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name), status=1');
            $cat->bind_param('ss', $categoryName, $categorySlug);
            $cat->execute();
            $catFind = $conn->prepare('SELECT id FROM mock_test_categories WHERE slug=? LIMIT 1');
            $catFind->bind_param('s', $categorySlug);
            $catFind->execute();
            $categoryId = (int)$catFind->get_result()->fetch_assoc()['id'];

            $title = 'Computer Proficiency Mock Test – 100 Questions | कंप्यूटर प्रवीणता मॉक टेस्ट – 100 प्रश्न';
            $examName = 'Computer Proficiency / Computer Efficiency Examination | कंप्यूटर प्रवीणता परीक्षा';
            $description = "This bilingual mock test contains 100 original questions covering computer fundamentals, Windows, keyboard shortcuts, MS Office, internet, networking and cyber security.\nयह द्विभाषी मॉक टेस्ट कंप्यूटर मूलभूत ज्ञान, Windows, कीबोर्ड शॉर्टकट, MS Office, इंटरनेट, नेटवर्किंग और साइबर सुरक्षा के 100 मौलिक प्रश्नों पर आधारित है।";
            $instructions = "• Total Questions: 100 / कुल प्रश्न: 100\n• Duration: 90 Minutes / समय: 90 मिनट\n• Correct Answer: +1 Mark / सही उत्तर: +1 अंक\n• Wrong Answer: -0.25 Mark / गलत उत्तर: -0.25 अंक\n• Unanswered questions carry no marks. / बिना उत्तर वाले प्रश्न पर कोई अंक नहीं।\n• Read both English and Hindi text carefully before answering. / उत्तर देने से पहले अंग्रेजी और हिंदी दोनों पाठ ध्यान से पढ़ें।";
            $language = 'English + Hindi';
            $status = 'draft';
            $insertTest = $conn->prepare("INSERT INTO mock_tests(category_id,title,slug,exam_name,description,instructions,duration_minutes,marks_per_correct,negative_marks,passing_percentage,language,randomize_questions,randomize_options,show_answers,publication_status) VALUES(?,?,?,?,?,?,90,1.00,0.25,40.00,?,0,0,1,?)");
            $insertTest->bind_param('isssssss', $categoryId, $title, $slug, $examName, $description, $instructions, $language, $status);
            $insertTest->execute();
            $testId = (int)$conn->insert_id;

            $qStmt = $conn->prepare('INSERT INTO mock_test_questions(test_id,question_text,explanation,difficulty,sort_order) VALUES(?,?,?,?,?)');
            $oStmt = $conn->prepare('INSERT INTO mock_test_options(question_id,option_text,is_correct,sort_order) VALUES(?,?,?,?)');
            foreach ($bank as $index => $item) {
                $order = $index + 1;
                $qStmt->bind_param('isssi', $testId, $item['question'], $item['explanation'], $item['difficulty'], $order);
                $qStmt->execute();
                $questionId = (int)$conn->insert_id;
                foreach ($item['options'] as $optionIndex => $optionText) {
                    $isCorrect = $optionIndex === (int)$item['correct'] ? 1 : 0;
                    $optionOrder = $optionIndex + 1;
                    $oStmt->bind_param('isii', $questionId, $optionText, $isCorrect, $optionOrder);
                    $oStmt->execute();
                }
            }
            $conn->commit();
            header('Location: edit-test.php?id=' . $testId);
            exit;
        } catch (Throwable $exception) {
            $conn->rollback();
            $message = 'Could not create the mock test: ' . $exception->getMessage();
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1">Computer Proficiency – 100 Questions</h2>
            <p class="text-muted mb-0">Create a fully editable bilingual draft test with answers and explanations.</p>
        </div>
        <a class="btn btn-outline-secondary" href="manage-tests.php">Back</a>
    </div>

    <?php if (!$ready): ?>
        <div class="alert alert-warning">Mock Test tables are not available. Import the Mock Test migration first.</div>
    <?php elseif ($message !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <h3 class="h5">What will be created</h3>
            <ul>
                <li>100 bilingual English + Hindi questions</li>
                <li>Four bilingual options for every question</li>
                <li>Correct answer and bilingual explanation</li>
                <li>90-minute duration, +1 correct and -0.25 incorrect marking</li>
                <li>Draft status so you can edit and verify before publishing</li>
            </ul>
            <?php if ($existingId > 0): ?>
                <div class="alert alert-info">This test already exists. No duplicate will be inserted.</div>
                <a class="btn btn-primary" href="edit-test.php?id=<?= $existingId ?>">Open Existing Test for Editing</a>
            <?php elseif ($ready): ?>
                <form method="post" onsubmit="return confirm('Create the bilingual 100-question draft mock test now?')">
                    <button class="btn btn-success btn-lg" type="submit"><i class="bi bi-database-add"></i> Create 100-Question Draft Test</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>