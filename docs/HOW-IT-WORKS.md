# ZeroHunt explained simply

This guide explains the whole project in plain words, with everyday comparisons and real-life situations. Read it once before the project review and you will be able to explain every screen and answer most questions.

**Contents**

1. [The problem in one story](#1-the-problem-in-one-story)
2. [Words you need to know](#2-words-you-need-to-know)
3. [The big picture: what happens when you click Investigate](#3-the-big-picture-what-happens-when-you-click-investigate)
4. [The six agents: a detective team](#4-the-six-agents-a-detective-team)
5. [How the system decides the verdict](#5-how-the-system-decides-the-verdict)
6. [How the system learns](#6-how-the-system-learns)
7. [The five demo cases as stories](#7-the-five-demo-cases-as-stories)
8. [The privacy scanner](#8-the-privacy-scanner)
9. [Making your own investigation](#9-making-your-own-investigation)
10. [Where the LLM fits in](#10-where-the-llm-fits-in)
11. [The rules behind the built-in reasoner](#11-the-rules-behind-the-built-in-reasoner)
12. [What this project does not do (be honest)](#12-what-this-project-does-not-do-be-honest)
13. [Questions you may be asked](#13-questions-you-may-be-asked)

---

## 1. The problem in one story

Imagine a bank with security guards. The guards carry a book of photos of known thieves. When someone in the book walks in, the alarm rings. This works well, **until a new thief arrives whose photo is not in the book.** That thief walks straight past.

Most security software works like that book. Antivirus programs and firewalls look for **signatures**, fingerprints of attacks that were seen before. A **zero-day attack** is an attack nobody has seen yet, so there is no fingerprint, and the software stays silent.

What catches the new thief? A **good detective** who looks at **behavior** instead of faces:

> "Why is this person walking into the vault at 3 a.m.? Why did they borrow the manager's keys? Why are they carrying bags out of the back door?"

None of those actions alone proves a crime. Together, they tell a story.

**ZeroHunt is a team of AI detectives that reads computer logs and looks for that kind of suspicious story,** even when no known fingerprint matches. And like a real detective, it remembers every case it has solved, so it gets better over time.

---

## 2. Words you need to know

| Word | Simple meaning | Everyday comparison |
|---|---|---|
| **Log** | A line a computer writes every time something happens: "user X logged in at 10:02", "program Y started" | A CCTV recording or a visitor register at the gate |
| **Host** | One computer or server, for example `FIN-WS-114` (a finance workstation) | One house on a street |
| **Threat hunting** | Actively searching logs for hidden attackers, instead of waiting for an alarm | A detective patrolling, not just waiting for the burglar alarm |
| **Zero-day attack** | An attack using a method nobody knows yet, so no security tool has a fingerprint for it | A thief with a brand-new trick |
| **Signature** | A known fingerprint of an attack (a file hash, a bad website address) | A photo in the "wanted" book |
| **False alarm** | Something that looks suspicious but is actually normal | The smoke alarm going off when you make toast |
| **LLM** (Large Language Model) | An AI that reads and writes text, like ChatGPT. We use **Llama 3.2** by Meta, running on our own laptop | A very well-read assistant who can explain things |
| **Agent** | An AI worker with one specific job and its own instructions | One member of a detective team: the fingerprint expert, the interviewer… |
| **RAG** (Retrieval-Augmented Generation) | Before the AI answers, we **search** our knowledge and **give it the relevant pages** | An **open-book exam**: the AI looks things up instead of answering from memory alone |
| **Embedding / vector** | Turning text into a list of numbers that captures its **meaning**, so similar texts get similar numbers | Giving every book in a library a shelf position, so books on the same topic sit next to each other |
| **Similarity score** | How close two pieces of text are in meaning, from 0 (unrelated) to 1 (the same) | "How similar are these two crime scenes?" |
| **MITRE ATT&CK** | A free, worldwide catalogue of attacker techniques, each with an ID like `T1003.001` (stealing passwords from memory) | A police handbook of known criminal methods |
| **LSASS** | A Windows process that holds passwords in memory. Attackers love to read it | The office key cabinet |
| **PII** (Personally Identifiable Information) | Personal data: name, phone, email, Aadhaar, PAN, card number… | Anything that can identify you or be misused |
| **OCR** (Optical Character Recognition) | Reading text out of an image | Your phone reading the text on a photographed bill |

---

## 3. The big picture: what happens when you click Investigate

```
 1. Logs come in         2. Evidence fusion          3. Six agents investigate      4. Verdict
 (network, computer,  →  (put everything into    →   (interpret, connect, look   →  Novel / Known /
  login, threat feeds)    one timeline and link)      up, accuse, challenge,         Rejected / Uncertain
                                                       verify)
                                                                                        │
 5. The system learns  ←────────────────────────────────────────────────────────────────┘
    (memory, novelty history, knowledge weights). The next investigation starts smarter.
```

**Situation:** A company's finance computer behaves strangely at 4 a.m. The logs come from five different places: the process monitor, the endpoint security tool, the login server, the network firewall and the threat-intelligence feed. Each tool sees only a piece.

1. **Evidence fusion** puts all pieces on one timeline and gives each event an ID: `EV-2101`, `EV-2102`, … These IDs are like evidence bag labels in a police station.
2. **The six agents** work through the case one after the other. Every agent must point to the evidence IDs it used. **No evidence, no claim.**
3. The last agent gives a **verdict**.
4. The case is **saved to memory**, so next time something similar happens, the system already knows.

---

## 4. The six agents: a detective team

Think of a police investigation team. Each person has one job, and they work in order.

| # | Agent | Team member | What it does | Example from demo case 1 |
|---|---|---|---|---|
| 1 | **Evidence interpretation** | The **forensic expert** | Reads each log line and explains what is suspicious about it | "An unsigned module was loaded by a trusted updater. LSASS memory was read, which is how attackers steal passwords." |
| 2 | **Behavioral correlation** | The **investigator with the pinboard** | Connects events by computer, user and time into one chain | "Updater started → unknown DLL loaded → passwords read → logons to 3 servers → secret DNS messages → data sent out. All within 4 minutes." |
| 3 | **Contextual retrieval (RAG)** | The **records officer** | Searches the MITRE handbook and the files of past cases for anything similar | "Closest technique: DLL Side-Loading. Closest old case: a backup job, but only 29% similar, not the same thing." |
| 4 | **Threat hypothesis (ECTHA)** | The **lead detective** | Writes the theory of what happened, as a chain of attack steps, each backed by evidence | "This is one intrusion: side-loading → credential theft → lateral movement → data theft through DNS." |
| 5 | **Adversarial challenge** | The **defence lawyer** | Tries to prove the theory **wrong** by suggesting innocent explanations, then checks each against the evidence | "Maybe it is a normal software update?" → **Refuted**: the DLL is not in the vendor's release. |
| 6 | **Verification and zero-day assessment** | The **judge** | Checks the reasoning is consistent, scores confidence and novelty, gives the verdict | "Novel behavior (possible zero-day), confidence 0.94, novelty 0.85." |

**Why have a "defence lawyer" agent?** AI can be over-confident. Step 5 forces the system to consider innocent explanations before accusing anyone. That reduces false alarms, which is a huge problem in real security teams: analysts receive thousands of alerts a day and most are false.

**Why must every claim cite evidence (EV-…)?** So a human can check it. In the app, hover over any `EV-` chip and the matching log line lights up on the right. This is what **evidence-centric** means in the project title (ECTHA = Evidence-Centric Threat Hypothesis Assembly).

---

## 5. How the system decides the verdict

The judge (step 6) calculates two numbers:

- **Confidence**: *how sure are we that this is an attack?* Each suspicious sign adds points (reading LSASS adds a lot; a new domain adds a little). Signs of normal activity subtract points (an approved tool, a scheduled time window). Memory also counts: if a very similar case was a false alarm before, confidence drops a lot.
- **Novelty**: *how new is this?* High when **nothing** matches: not in threat intelligence, not in the MITRE handbook, not in memory.

| Confidence | Novelty | Verdict | Meaning in plain words |
|---|---|---|---|
| below 0.35 | any | **Rejected** | "This is normal. False alarm." |
| 0.35 to 0.60 | any | **Uncertain** | "We are not sure. A human must decide." |
| 0.60 or more | 0.60 or more | **Novel behavior** | "This is an attack, and we have never seen it. Possible zero-day." |
| 0.60 or more | below 0.60 | **Known technique** | "This is an attack, and we recognize it." |

The exact points and formulas are in [section 11](#11-the-rules-behind-the-built-in-reasoner).

**Situation:** A doctor sees a patient with fever, rash and joint pain. If the symptoms match a known disease, the diagnosis is "known". If they clearly mean something serious but match no known disease, that is "novel", and it is reported urgently. If the patient just ran up the stairs, it is a false alarm. If the doctors on the team disagree, a senior specialist decides.

---

## 6. How the system learns

**Important:** we never retrain the LLM. Retraining needs huge computers and weeks of time. Instead, the system learns the way a person learns from experience: **by remembering and looking things up.** After every verdict, four things happen automatically.

### 6.1 Investigation memory (IEM): "the case files"

**Comparison:** an experienced doctor remembers past patients. When a new patient has the same symptoms as someone last month, the doctor recognizes it immediately.

Every finished case is saved, **including false alarms**. The records officer (agent 3) searches these files at the start of every new case.

**Situation in the demo:** Case 1 (finance workstation) is a brand-new attack, so it is "Novel". Two days later the **same attack** hits a second finance computer (case 2). This time agent 3 finds case 1 in memory with a high similarity, and the verdict becomes **"Known"**. **Ten minutes ago it was a zero-day, now the system recognizes it.** This is the most important moment of the demo.

**Situation with a false alarm:** The nightly backup job reads hundreds of files on many servers. That looks like data theft. But memory holds an old case where an analyst confirmed "this is just the backup job". So the system suppresses the alert and the analyst is not disturbed again.

### 6.2 Novelty trajectories (BNT): "the temperature chart"

**Comparison:** a patient's temperature is 37.0, then 37.2, then 37.5, then 37.9. No single reading is alarming, but the **trend** is.

Some attackers move slowly on purpose, doing a little more each day so nothing looks alarming. ZeroHunt records a novelty score for each computer or account **every time it is investigated**. The **Novelty trajectories** page draws these as lines. In the demo, `FIN-WS-114` stays in the normal band for several cases, then climbs step by step until it crosses the red "novel" line.

### 6.3 Contradictions (CGIR): "the jury disagrees"

**Comparison:** when a jury cannot agree, the judge does not flip a coin. The case goes back for more evidence, and a final decision is made by a responsible person.

When the agents disagree (some say "malicious", some "benign"), the verdict is **Uncertain**. The **Contradictions** page shows how each agent voted and why, and what fact still needs checking. A human analyst decides, writes a short note, and clicks **Resolve as benign** or **Resolve as malicious**. That decision goes into memory, so **the next similar case will not be uncertain.**

### 6.4 Adaptive retrieval: "bookmarks in the handbook"

**Comparison:** a student who keeps finding the same useful chapter in a textbook puts a bookmark there, and flips to it first next time.

Every MITRE technique in the knowledge base has a weight (starting at 0.50). When a technique helps confirm a real attack, its weight goes up. When it led to a false alarm, it goes down. Search results are ranked by **similarity × weight**, so useful knowledge comes first.

---

## 7. The five demo cases as stories

Run them **in this order** (later cases depend on earlier ones). Reset the demo data first (**System status → Reset demo data**).

### Case 1: Finance workstation, signed updater loads unknown module → **Novel (possible zero-day)**

**The story:** At 4:12 a.m. on finance computer `FIN-WS-114`, a trusted software updater starts. It quietly loads a DLL file (a code library) that is **not signed** and **not part of the official update**. That code reads the Windows password store (LSASS). A minute later the same account logs in to 3 servers in 90 seconds, outside its normal hours. Then the computer starts sending strange DNS "TXT" messages to a website that was registered only days ago, and 1.8 MB of data goes out towards the finance database server. Threat intelligence has **no record** of the file or the website.

**Real-world comparison:** a delivery van with a genuine company logo drives into the office car park, but the driver is someone nobody knows, he heads straight for the key cabinet, and leaves with boxes.

**What the system does:** finds 6+ suspicious signs, links them into one chain, finds no match anywhere, and the defence lawyer's innocent explanations are all refuted.

**Verdict:** **Novel behavior**, confidence about 0.94, novelty about 0.85.

**Say:** "No signature matched, so normal antivirus would stay silent. Our agents caught it from the behavior chain."

### Case 2: Second finance workstation, same behavior two days later → **Known**

**The story:** The same trick appears on another finance computer, `FIN-WS-121`.

**What the system does:** agent 3 searches memory and finds case 1 with high similarity.

**Verdict:** **Known technique**, confidence about 0.88.

**Say:** "Ten minutes ago this was a zero-day. Now the system recognizes it from its own memory, without retraining anything."

### Case 3: Nightly backup job reads file servers → **Rejected (false alarm)**

**The story:** At night, a service account logs in to many file servers and reads lots of files over the network (SMB). On paper that looks exactly like an attacker stealing data.

**Real-world comparison:** the night cleaner walking through every office with a big bag. Suspicious at first glance, completely normal once you know who it is.

**What the system does:** sees the activity is from the **signed backup software, inside its scheduled window**, and memory holds a case where an analyst confirmed this is normal.

**Verdict:** **Rejected**, confidence about 0.02.

**Say:** "Learning from false alarms is as important as learning from attacks. It saves analysts from chasing the same harmless activity every night."

### Case 4: VPN portal credential stuffing → **Known**

**The story:** Thousands of failed logins hit the company's VPN (remote access gate) using many different usernames, which is someone trying leaked passwords from the internet. Then **one login succeeds** from an IP address that **is listed in threat feeds**, and that session opens a remote desktop (RDP) connection inside the network.

**Real-world comparison:** someone trying hundreds of keys on the front door until one fits, and the person is already on the police watch list.

**Verdict:** **Known technique**, confidence about 0.74. This is a well-known attack in the MITRE handbook.

**Say:** "Not every attack is a zero-day. The system still recognizes known attacks and tells them apart from new ones."

### Case 5: Developer laptop runs PowerShell download cradle → **Uncertain**

**The story:** On a developer's laptop, PowerShell downloads a script from the internet and runs it straight away (a "download cradle"). Attackers do this all the time. **But** the script matches the team's own build repository, and developers often run setup scripts this way.

**Real-world comparison:** a man climbing in through a window at night. A burglar? Or the owner who forgot his keys? You need to check.

**What the system does:** the agents genuinely disagree. The forensic expert says "malicious", the records officer says "matches the team's repository", the defence lawyer's innocent explanation **holds**. Confidence lands in the middle (about 0.39).

**Verdict:** **Uncertain**. Open **Contradictions**, show the votes, type a note such as *"Script committed by the build team, hash verified"* and click **Resolve as benign**.

**Say:** "When the AI is not sure, it does not guess. It asks a human, and learns from the answer."

---

## 8. The privacy scanner

**Why it is in a threat-hunting project:** logs and evidence often contain personal data (names, phone numbers, emails). Before evidence is stored or shared, that data must be protected. Leaked accounts are also a common starting point for attacks (case 4 used leaked passwords).

### Situation 1: an HR email pasted into a ticket

An employee pastes an email into a support ticket. It contains a phone number, an email, an Aadhaar number and a PAN. **Text scanner** finds each one, replaces it with a label like `[REDACTED_AADHAAR]`, shows a list with partly hidden values (`23••••••••23`) and gives a **risk score** (0–100). More sensitive data (cards, Aadhaar, SSN) raises the score more than an email address.

Card numbers are checked with the **Luhn algorithm**, the same check digit test banks use, so random 16-digit numbers are not wrongly flagged.

### Situation 2: a scanned form

Someone uploads a photo of a filled-in personal information form. The **Image scanner** reads the text with OCR (in the browser, nothing is uploaded to any website) and scans it the same way. Try it with `data/samples/personal_information_form.png`.

### Situation 3: "has my email leaked?"

The **Breach monitor** checks an email address against a list of data breaches and shows which breaches contain it and what leaked (passwords, phone numbers…). Try `john.doe@example.com`: it appears in 2 breaches. The list in this project is **made up for the demo**; a real system would use a service such as *Have I Been Pwned*.

---

## 9. Making your own investigation

Yes, you can investigate your own logs. Go to **New investigation**, scroll down past the five sample cards to **Upload evidence**, optionally type a title, choose a CSV file and click **Fuse evidence and investigate**. The agents run on your file exactly like on the samples.

### The file format

A CSV file (you can make it in Excel and **Save As → CSV**) with these six columns, one row per event, up to 200 rows:

| Column | What to write | Example |
|---|---|---|
| `timestamp` | Date and time | `2026-12-05 22:41:10` |
| `source` | Which tool saw it: `process`, `endpoint`, `auth`, `network` or `threat_intel` | `process` |
| `host` | Computer name | `HR-SRV-07` |
| `user` | Account name (can be empty) | `p.nair` |
| `event` | Short title of what happened | `PowerShell started with hidden window` |
| `detail` | Longer description. **The agents read this most carefully** | `powershell -nop -w hidden -enc ... spawned by mshta.exe` |

### Two ready-made examples to try

Both files are in [`docs/examples/`](examples/). We tested both.

**Example A: [`hr_server_phishing.csv`](examples/hr_server_phishing.csv) → Novel**

*Story:* An HR employee opens an "invoice" attachment from an email at 10:41 p.m. It starts a hidden PowerShell command, which reads the password store (LSASS), logs in to the payroll server and 3 file servers outside normal hours, and sends 1.2 MB to a website registered 3 days ago. Threat feeds know nothing about it.

*Result:* **Novel behavior**, confidence 0.72, novelty 0.65. The agents linked all 6 events into one chain within 6 minutes and mapped them to MITRE techniques (credential dumping, valid accounts, newly registered domains, exfiltration).

*Try this:* upload the **same file again**. The second time, agent 3 finds the first run in memory (similarity 0.63) and the verdict becomes **Known** (confidence 0.82, novelty 0.16). That is the learning loop, with your own data.

**Example B: [`weekly_vulnerability_scan.csv`](examples/weekly_vulnerability_scan.csv) → Rejected**

*Story:* Every Saturday at 2 a.m., the security team's Nessus scanner logs in to 40 servers and probes their ports. It looks like an attacker mapping the network, but it is the company's own scheduled security check.

*Result:* **Rejected**, confidence 0.02. The innocent explanations held (an approved, signed tool; a scheduled weekly window; the same volume as previous weeks), and memory already had a similar false alarm.

### Tips for writing your own scenario

The agents look for **behavior words** in the `event` and `detail` columns. Write them the way a security tool would describe what happened.

| Makes it look **more suspicious** | Makes it look **more normal** |
|---|---|
| `unsigned module` / `unsigned dll` | `inside the scheduled window`, `scheduled nightly`, `scheduled weekly` |
| `not in the vendor release` | `signed by tenant certificate` |
| `lsass` (password store access) | an approved tool name: `veeam`, `intune`, `nessus` |
| `rundll32`, `regsvr32`, `mshta` | `team repository`, `build script` |
| `network logons to 4 hosts`, `outside the user's normal hours` | `same volume as previous` |
| `TXT queries`, `high entropy`, `registered 3 days ago` | |
| `outbound`, `failed logon`, `50 different usernames` | |
| `IEX`, `DownloadString`, `-enc`, `-w hidden`, `RDP` | |
| `matched known` / `listed in 2 threat feeds` (known attack) | |
| `no match` (nothing in threat feeds, which raises novelty) | |

**Situation to try in class:** copy `hr_server_phishing.csv`, change the details so the user logs in "inside the scheduled window" with "intune", and remove the LSASS line. Upload it and the verdict changes from **Novel** to **Rejected**: confidence falls from 0.72 to about 0.11, because the password-theft sign is gone and two normal signs (approved tool, scheduled window) each take away 0.20. See [section 11](#11-the-rules-behind-the-built-in-reasoner) for the points. This shows that the decision really depends on the evidence.

---

## 10. Where the LLM fits in

- **With Ollama installed** (see the README), each agent sends its instructions and the evidence to **Llama 3.2**, running **on your own laptop**. No internet, no API key, no data leaves the computer. This matters in security: you cannot send company logs to an outside chatbot.
- Under every step, **View prompt sent to the LLM** shows exactly what the agent asked. This is the clearest way to show the LLM is really used.
- **Without Ollama**, a built-in rule-based reasoner gives the answers (explained in [section 11](#11-the-rules-behind-the-built-in-reasoner)), so the demo never fails. The top bar always shows which one is active (`Built-in reasoner` or `llama3.2:3b via Ollama`).
- **RAG** happens in step 3: the evidence is turned into a vector (with the `nomic-embed-text` model, or a simple keyword vector without Ollama), compared with every MITRE technique and every past case, and the best matches are added to the prompt.

**Comparison:** the LLM is a smart new employee. RAG is handing them the company handbook and the old case files before they start. Memory is them writing a report after every case for the next person to read.

---

## 11. The rules behind the built-in reasoner

When Ollama is not running, the agents follow fixed rules instead of asking the LLM. Even **with** the LLM, the final score and verdict (step 6) always come from these rules. This section explains them completely, so you can predict and explain every verdict.

### 11.1 The big idea: a points checklist

Picture a security guard with a printed checklist: *"Entered the vault at night: 15 points. Borrowed the manager's keys: 12 points. Is the cleaner on the normal night shift: minus 20 points."* Add the points, and the total tells the guard whether to raise the alarm.

The built-in reasoner does exactly that. It reads the **`event` and `detail` text** of every log line, looks for certain words, and adds or subtracts points. The checklist is in `includes/fusion.php` (the `INDICATORS` list), and what each agent does with it is in `includes/agents.php`.

### 11.2 Rule 1: spot the signs (23 patterns)

**Suspicious signs (add points)**

| Words it looks for | What it means | Points |
|---|---|---|
| `IEX`, `DownloadString`, `Invoke-WebRequest` | PowerShell downloads and runs a script | +0.20 |
| `lsass` | Reading the Windows password store | +0.15 |
| `matched known`, `listed in 2 threat feeds` | Already on a threat watch list | +0.15 |
| `unsigned module`, `unsigned dll` | Unknown, unsigned code was loaded | +0.12 |
| `TXT queries` | Secret messages hidden in DNS lookups | +0.10 |
| `failed logon` | Many failed logins | +0.10 |
| `50 different usernames` (any number of 2+ digits) | Many usernames tried, a leaked password list | +0.10 |
| `succeeded … after 200 failed` | A login worked after many failures | +0.10 |
| `not in the vendor release`, `not in the published` | The file is not part of the genuine update | +0.08 |
| `rundll32`, `regsvr32`, `mshta` | A Windows tool misused to run code | +0.08 |
| `network logons`, `logons to 3 hosts` | Jumping from computer to computer | +0.08 |
| `-nop`, `-enc`, `-w hidden` | PowerShell options used to stay hidden | +0.08 |
| `outside the` (normal window) | Activity at an unusual time | +0.06 |
| `registered 3 days ago`, `newly registered` | A brand-new website | +0.06 |
| `outbound`, `first connection between` | Data leaving the computer | +0.06 |
| `entropy` | Random-looking names | +0.04 |
| `database`, `1433` | The database was touched | +0.04 |
| `RDP` | A remote desktop session was opened | +0.04 |

**Normal signs (subtract points)**

| Words it looks for | What it means | Points |
|---|---|---|
| `inside the`, `scheduled nightly`, `scheduled weekly` | Happens on its documented schedule | −0.20 |
| `veeam`, `intune`, `nessus`, `signed by tenant` | An approved company tool | −0.20 |
| `same volume as previous` | Same as every other night | −0.15 |
| `team repository`, `build script` | The team's own script | −0.05 |

**Special sign:** `no match` (threat feeds know nothing about it) adds 0 points, but it makes the case look **new** (Rule 4).

### 11.3 Rule 2: what each agent does without the LLM

| Step | Agent | Its rule |
|---|---|---|
| 1 | Evidence interpretation | For each sign found, writes a ready-made sentence, for example *"LSASS memory was read, which is how attackers steal passwords"*, followed by the log IDs where it appeared. At most 6 sentences. |
| 2 | Behavioral correlation | Keeps only the log lines that contain a suspicious sign, puts them in time order joined by arrows, measures the time from first to last, and names the account. |
| 3 | Contextual retrieval (RAG) | **Pure maths, the same with or without the LLM.** All the evidence text becomes a vector and is compared with every MITRE technique and every past case. The 3 closest of each are shown. A past case counts as **the same behavior** if the similarity is **0.45 or more** (0.78 when the Ollama embedding model is used, because its scores run higher). |
| 4 | Threat hypothesis | Each suspicious sign maps to a MITRE technique (for example `lsass` → T1003.001 *LSASS Memory Credential Dumping*). Lists those techniques and states that the evidence forms one chain from the first event to the last. |
| 5 | Adversarial challenge | Chooses the innocent explanations that fit the signs found and tests each with a simple rule (table below). |
| 6 | Verification | Calculates **confidence** and **novelty** and gives the verdict (Rules 3 to 5). |

**Step 5: the innocent explanations and how each is tested**

| If the log has… | Innocent explanation tried | It **holds** only if… |
|---|---|---|
| an unsigned module | "It is a normal vendor update" | the log does **not** say "not in vendor release" |
| logons to many hosts | "Service accounts do this as part of scheduled jobs" | the activity is inside its schedule and not "outside the" window |
| DNS TXT queries | "Email security tools make these lookups" | never: many queries to one brand-new domain do not fit |
| failed logons | "Users mistyped their passwords" | never: hundreds of usernames do not fit typos |
| a PowerShell download | "Developers run setup scripts like this" | the script matches the team repository |
| an approved tool or a schedule | "It is an approved tool doing its job" | always |
| none of the above | "It is normal user activity" | always |

### 11.4 Rule 3: confidence, "how sure are we that this is an attack?"

```
Start at 0.15
+ the points of every sign found (Rule 1), kept between 0.02 and 0.94
− 0.25  if a similar FALSE ALARM is in memory AND an innocent explanation holds
+ 0.10  if a similar CONFIRMED ATTACK is in memory
− 0.05  for each innocent explanation that holds
```

### 11.5 Rule 4: novelty, "how new is this?"

```
Start at 0.30
+ 0.25  threat feeds have "no match"
+ 0.10  brand-new website
+ 0.10  unsigned module
+ 0.10  file not in the vendor release
− 0.30  already on a threat watch list
Then: if memory holds a similar confirmed attack, novelty is cut sharply.
      The closer the match, the bigger the cut.
```

### 11.6 Rule 5: the verdict

| Confidence | Novelty | Verdict |
|---|---|---|
| below 0.35 | any | **Rejected** (false alarm) |
| 0.35 to 0.59 | any | **Uncertain** (a human decides) |
| 0.60 or more | 0.60 or more | **Novel behavior** (possible zero-day) |
| 0.60 or more | below 0.60 | **Known technique** |

### 11.7 The five demo cases, worked out

These are the exact numbers the app shows.

| Case | How confidence is reached | Confidence | How novelty is reached | Novelty | Verdict |
|---|---|---|---|---|---|
| **1** Finance side-loading | 11 suspicious signs: 0.15 + 0.87 = 1.02, capped at 0.94. All 3 innocent explanations fail. | **0.94** | 0.30 + 0.25 (no match) + 0.10 + 0.10 + 0.10 | **0.85** | **Novel** |
| **2** Same attack, second computer | 7 signs: 0.15 + 0.63 = 0.78, plus 0.10 because case 1 is in memory | **0.88** | Starts at 0.85, cut because case 1 matches (similarity 0.56) | **0.40** | **Known** |
| **3** Nightly backup | 0.15 + 0.08 − 0.20 − 0.20 − 0.15 = −0.32, raised to the minimum 0.02 | **0.02** | Only the starting 0.30: no "no match", no new website | **0.30** | **Rejected** (confidence below 0.35 decides; novelty does not matter) |
| **4** VPN password guessing | 0.15 + 0.49 = 0.64, plus 0.10 for a similar confirmed case in the starting memory | **0.74** | 0.30 − 0.30 (on a watch list) = 0, raised to the minimum 0.02 | **0.02** | **Known** |
| **5** Developer PowerShell | 0.15 + 0.34 − 0.05 = 0.44. The "developer script" explanation holds: −0.05 | **0.39** | 0.30 + 0.25 (no match) | **0.55** | **Uncertain** (confidence between 0.35 and 0.59) |

**Notice the role of memory in case 2.** Without memory it would score exactly like case 1 and be called Novel. The two memory rules (+0.10 confidence, novelty cut) are what turn it into Known. That is the learning, in numbers.

### 11.8 What changes when the LLM is running

- **Steps 1, 2, 4 and 5:** Llama 3.2 writes the explanations itself instead of using ready-made sentences. In step 5 it invents its own innocent explanations and decides which ones hold, and those decisions feed into the confidence score.
- **Step 3:** the same maths; only the vector model is better (`nomic-embed-text`).
- **Step 6:** the score and verdict still come from Rules 3 to 5. The LLM only writes the final explanation and is told *"Do not change the verdict"*.

**Why design it this way?** The rules make every verdict **repeatable and explainable**: the same evidence always gets the same result, and you can show exactly why. The LLM adds natural-language reasoning on top but cannot invent a verdict. Many real security products combine rules and AI the same way.

### 11.9 Limits of the rules (say this honestly if asked)

- **The rules match words; they do not understand meaning.** A line containing "lsass" scores even if it describes something harmless, and an attack described in different words scores low.
- **The point values were set by hand** so the demo cases behave sensibly. They were not learned from data. A natural next step is to learn the weights from labelled datasets such as CICIDS2017.

---

## 12. What this project does not do (be honest)

Examiners respect honest answers. If asked, say:

- **It is a prototype for research and demonstration.** It works on small, prepared log files (up to 200 events), not on a live company network.
- **The sample logs and breach list are fictional.** They are written in the style of public research datasets (CICIDS2017, LANL) so each step can be explained live.
- **We did not train an LLM.** We use a pre-trained open model and add knowledge with RAG and memory. Training an LLM from scratch needs large GPU clusters and huge datasets; a pre-trained model plus RAG is the practical approach.
- **The detection rules recognize 23 behavior patterns** (18 suspicious, 4 normal, plus "no match", which raises novelty). A log full of events with none of those words will come out as Rejected or Uncertain.
- **It does not block attacks.** It investigates and explains. Blocking would be the job of other tools (firewall, EDR) after an analyst confirms.

---

## 13. Questions you may be asked

| Question | Simple answer |
|---|---|
| Is this an app or a website? | A **web application**. It runs on a local web server (XAMPP) and opens in a browser. |
| Which language and database? | PHP for the server side, MySQL for storage, HTML/CSS/JavaScript for the screens. |
| Which LLM? From where? | **Llama 3.2 (3B)** by Meta, downloaded with **Ollama** (`ollama pull llama3.2:3b`). Ollama gets models from its own library; the same model is also published on Hugging Face. |
| Did you train it? | No. It is pre-trained. We use **RAG** and **investigation memory** so it gets better without retraining. |
| Where is RAG used? | Step 3 (Contextual retrieval). The evidence is compared with the MITRE knowledge base and past cases; the best matches go into the prompt. |
| How did you build the agents? | Each agent is a PHP function with its own role, its own prompt and its own input. The output of one becomes the input of the next. |
| Where are the datasets from? | Sample logs follow the style of CICIDS2017 and LANL; attack knowledge comes from MITRE ATT&CK. All names and IPs are fictional. |
| How do you detect a zero-day? | Strong evidence of malicious behavior **plus** high novelty: no match in threat intelligence, the knowledge base or memory. |
| What if the AI is wrong? | Step 5 challenges every theory, every claim cites evidence a human can check, and unclear cases go to an analyst (Contradictions). |
| What happens if Ollama is not running? | A built-in reasoner answers instead, and the screen says so. Everything else works the same. |
| Why a privacy scanner? | Evidence often contains personal data, which must be masked before storing or sharing, and leaked accounts are a common attack entry point. |

For longer answers, with what our demo does and what production would need, see [VIVA-QA.md](VIVA-QA.md) (printable: [Project-Viva-QA.pdf](Project-Viva-QA.pdf)). For screenshots of every page, see [ZeroHunt-User-Guide.pdf](ZeroHunt-User-Guide.pdf).
