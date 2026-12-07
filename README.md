# ZeroHunt

**Multi-Agent Retrieval-Augmented Threat Hunting Framework for Zero-Day Attack Detection Using LLMs**

## In simple words

Normal security software is like a guard with a book of photos of known thieves: it only catches attackers it has seen before. A **zero-day attack** is a new trick that is not in any book, so it slips through.

**ZeroHunt is a team of six AI detectives** that reads computer logs and looks at *behavior* instead: *"Why did this program read the password store at 4 a.m., log in to three servers, and send data to a website created three days ago?"* Each detective has one job (read the evidence, connect the dots, look up similar cases, build a theory, argue against it, give a verdict), and every claim must point to a real log line. After each case the system **remembers the outcome**, so the next similar case is recognized immediately, without retraining the AI.

> **New here? Read [`docs/HOW-IT-WORKS.md`](docs/HOW-IT-WORKS.md) first** (also as a printable [PDF](docs/ZeroHunt-Explained-Simply.pdf)). It explains everything in plain words with everyday comparisons and real-life situations, including the story behind each demo case.

## Which document should I read?

| I want to… | Read |
|---|---|
| Install and run the project on my laptop | This README, sections 1 to 3 |
| Understand the project in simple words, with examples | [`docs/HOW-IT-WORKS.md`](docs/HOW-IT-WORKS.md) · [PDF](docs/ZeroHunt-Explained-Simply.pdf) |
| See every screen of the app with screenshots and what it is for | [`docs/ZeroHunt-User-Guide.pdf`](docs/ZeroHunt-User-Guide.pdf) |
| Understand the exact rules and points behind every verdict | [`docs/HOW-IT-WORKS.md` section 11](docs/HOW-IT-WORKS.md#11-the-rules-behind-the-built-in-reasoner) |
| Know exactly what to click and say in the project review | Section 4 below, and the case stories in [`docs/HOW-IT-WORKS.md` section 7](docs/HOW-IT-WORKS.md#7-the-five-demo-cases-as-stories) |
| Answer the viva questions (LLM, agents, RAG, datasets, Hugging Face…) | Section 6 below (short answers), full answers in [`docs/VIVA-QA.md`](docs/VIVA-QA.md) · [PDF](docs/Project-Viva-QA.pdf) |
| Try my own investigation | Section 4, "Using your own logs", and [`docs/examples/`](docs/examples/) |

## What it does

ZeroHunt is a web application for security analysts. You give it security logs (network, endpoint, login and threat-intelligence records). A team of six AI agents then investigates them step by step and decides whether the activity is:

| Verdict | Meaning |
|---|---|
| **Novel** | Malicious behavior that matches nothing known, a possible **zero-day** attack |
| **Known** | A known attack technique or a case seen before |
| **Rejected** | A false alarm (normal activity that only looked suspicious) |
| **Uncertain** | The agents disagree, so a human analyst decides |

Every finished investigation is saved back into memory, so the system gets better with each case without retraining the LLM.

It also includes a **Privacy scanner** that finds personal data (email, phone, card, Aadhaar, PAN and more) in text or in an uploaded image (OCR), and checks an email address against a breach list.

---

## 1. What you need

| Software | Why | Required? |
|---|---|---|
| [XAMPP](https://www.apachefriends.org/) (PHP 8.1+ with MySQL/MariaDB) | Runs the website and the database | **Yes** |
| [Ollama](https://ollama.com/download) | Runs the LLM locally on your laptop | Optional, recommended |
| Internet connection | Only for the image OCR library (tesseract.js) and for downloading models | Optional |

> **Without Ollama the app still works fully.** A built-in rule-based reasoner answers each agent step instead of the LLM, so the demo never breaks. The top bar shows which engine is running.

---

## 2. Install and run (Windows + XAMPP)

### Step 1: Get the code

Either download the ZIP from GitHub (**Code → Download ZIP**) and extract it, or clone it:

```powershell
git clone https://github.com/siddiqesq2004/cybersecurity.git C:\xampp\htdocs\cybersecurity
```

The folder must end up at **`C:\xampp\htdocs\cybersecurity`** (the folder that contains `index.php`).

### Step 2: Start Apache and MySQL

Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**. Both should turn green.

### Step 3: Open the app

Go to **http://localhost/cybersecurity** in your browser.

The database (`zerohunt`) and all demo data are **created automatically** on the first visit. You do not need to import any SQL file.

### Step 4: Sign in

| Username | Password |
|---|---|
| `analyst` | `analyst123` |

That's it. The app is running.

---

## 3. Optional: connect a real LLM (Ollama)

1. Install Ollama from https://ollama.com/download and open it once.
2. Download the two models (about 2.3 GB in total, one time only):

```powershell
ollama pull llama3.2:3b
```

```powershell
ollama pull nomic-embed-text
```

3. Open **System status** in the app. Ollama, the LLM model and the embedding model should now show as ready, and the top bar shows `llama3.2:3b via Ollama`.
4. Click **Ask the LLM** on that page to test it.

Now every agent step sends a real prompt to the LLM. Click **View prompt sent to the LLM** under any step to show the exact prompt.

> On a laptop without a GPU each step can take 10 to 60 seconds. If that is too slow for the review, close Ollama and the app switches back to the built-in reasoner instantly.

To use a different model, change `LLM_MODEL` in [`config.php`](config.php) (for example `llama3.1:8b`, `mistral`, `qwen2.5:3b`) and pull it with `ollama pull <name>`.

---

## 4. Demo script for the project review

Plan for **12 to 15 minutes**: about 3 minutes explaining the problem and the idea, 9 minutes of live demo, and 3 minutes of questions.

**Before the review (10 minutes earlier):**

1. Start **Apache** and **MySQL** in the XAMPP Control Panel and open http://localhost/cybersecurity.
2. Open **System status → Reset demo data**. This wipes old test runs so the demo starts clean. You will be signed out; sign in again (`analyst` / `analyst123`).
3. If you use Ollama: check **System status** shows the model as ready, and click **Ask the LLM** once to warm it up (the first answer is the slowest).
4. Keep `data/samples/personal_information_form.png` and `docs/examples/` open in File Explorer for the upload steps.
5. Use full screen (F11) and 100% browser zoom.

**Opening lines:** *"Normal security tools only catch attacks they have seen before. A zero-day attack has no signature, so it slips through. Our project uses a team of AI agents, powered by an LLM and RAG, that investigates behavior like an analyst would, and learns from every case."*

Run the samples **in this order**, because later cases learn from earlier ones:

| # | Go to **New investigation** and pick | The situation in simple words | Expected verdict | What to point out |
|---|---|---|---|---|
| 1 | **Finance workstation: signed updater loads unknown module** | A trusted updater secretly loads unknown code, steals passwords and sends data to a brand-new website. Nobody has seen this trick before. | **Novel** | No threat-intel match, high novelty: a zero-day. Open each agent step and show the evidence chips (EV-…). |
| 2 | **Second finance workstation, same behavior** | Two days later, the same trick on another finance computer. | **Known** | Step 3 (retrieval) finds case #1 in memory. **The system learned** from the last investigation. |
| 3 | **Nightly backup job reads file servers** | Looks like data theft, but it is the backup software doing its nightly job. Like the night cleaner walking through every office. | **Rejected** | Memory holds a similar false alarm, so it is suppressed. Show step 5 (adversarial challenge). |
| 4 | **VPN portal credential stuffing** | Thousands of password guesses at the remote-access gate; one works, from an address on a watch list. | **Known** | Matches MITRE ATT&CK techniques from the knowledge base. |
| 5 | **Developer laptop runs PowerShell download cradle** | A script is downloaded and run, which attackers do, but it comes from the team's own repository. Burglar or owner who forgot the keys? | **Uncertain** | Agents disagree. Go to **Contradictions** and resolve it as an analyst. |

Then show the learning pages:

- **Investigation memory**: every verdict (validated, rejected, conflicting) is stored.
- **Novelty trajectories**: FIN-WS-114 drifts slowly upward and then crosses the novelty line.
- **Contradictions**: agent votes and the analyst's final decision.
- **Knowledge base**: type a behavior (e.g. `dll side loading lsass`) and show retrieval ranking.
- **Evidence fusion**: logs from different sources merged into one timeline and linked.

Finally the **Privacy scanner**:

1. **Text**: paste text with an email, phone and card number. They are found and masked, with a risk score.
2. **Image**: upload [`data/samples/personal_information_form.png`](data/samples/personal_information_form.png). OCR reads it and finds the personal data.
3. **Breach check**: try `john.doe@example.com` (found in 2 fictional breaches).

**[`docs/ZeroHunt-User-Guide.pdf`](docs/ZeroHunt-User-Guide.pdf)** explains every screen with screenshots and what to say. The story behind each case, with a "say this" line, is in [`docs/HOW-IT-WORKS.md`](docs/HOW-IT-WORKS.md#7-the-five-demo-cases-as-stories).

### Using your own logs

Yes, you can investigate your own scenario. On **New investigation**, scroll down past the five sample cards to **Upload evidence**, choose a CSV file and click **Fuse evidence and investigate**. The six agents run on it exactly like on the samples.

The CSV needs these six columns, one row per event (max 200 rows). You can create it in Excel and use **Save As → CSV**.

```
timestamp,source,host,user,event,detail
2026-12-05 22:41:20,endpoint,HR-SRV-07,p.nair,Read access to LSASS memory,powershell.exe opened lsass.exe with read access
```

`source` is one of `network`, `endpoint`, `process`, `auth`, `threat_intel`. The agents read the `event` and `detail` text most closely, so describe what happened the way a security tool would.

Two tested examples are ready in [`docs/examples/`](docs/examples/):

| File | Situation | Result |
|---|---|---|
| [`hr_server_phishing.csv`](docs/examples/hr_server_phishing.csv) | An HR employee opens an email attachment at night; a hidden PowerShell reads passwords, logs in to the payroll server and sends data to a 3-day-old website | **Novel** (confidence 0.72). Upload it **a second time** and it becomes **Known**: the system learned from the first run |
| [`weekly_vulnerability_scan.csv`](docs/examples/weekly_vulnerability_scan.csv) | The security team's own Nessus scanner probes 40 servers in its scheduled weekly window | **Rejected** (false alarm) |

[`docs/HOW-IT-WORKS.md`](docs/HOW-IT-WORKS.md#9-making-your-own-investigation) lists the words that make an event look suspicious or normal, so you can write your own scenarios. The five sample files in `data/samples/` also work as templates.

---

## 5. How it works (short)

```
Logs (CSV) ──► Evidence fusion ──► 6 agents ──► Verdict ──► Memory, novelty history, knowledge weights
                                      ▲                              │
                                      └────── retrieval (RAG) ◄──────┘
```

| Step | Agent | What it does |
|---|---|---|
| 1 | Evidence interpretation | Reads each event and tags suspicious indicators |
| 2 | Behavioral correlation | Links events by host, user and time into one behavior chain |
| 3 | Contextual retrieval (RAG) | Vector search over MITRE ATT&CK and past investigations |
| 4 | Threat hypothesis (ECTHA) | Builds an evidence-backed attack hypothesis |
| 5 | Adversarial challenge | Tries to prove the hypothesis wrong with benign explanations |
| 6 | Verification and zero-day assessment | Scores confidence and novelty, gives the verdict |

After the verdict:

- **IEM** (Investigation Evolution Memory) stores the case, including false alarms.
- **BNT** (Behavioral Novelty Trajectories) tracks novelty per host or account across cases.
- **CGIR** (Contradiction-Guided Investigation Refinement) sends disagreements to an analyst.
- **Adaptive retrieval** raises or lowers knowledge-base weights based on what proved useful.

Without Ollama, every step follows a built-in rule set: suspicious words in the logs add points, normal ones subtract points, and memory matches raise or lower the score. Even with the LLM, the final verdict is calculated from these rules, so it is repeatable and explainable. The full rules with worked examples are in [section 11 of HOW-IT-WORKS](docs/HOW-IT-WORKS.md#11-the-rules-behind-the-built-in-reasoner).

**The LLM is not trained by us.** We use a pre-trained open model (Llama 3.2 3B from Meta, downloaded through Ollama) and give it knowledge through RAG. Embeddings come from `nomic-embed-text`; without Ollama, a 512-dimension hashed keyword vector is used instead.

---

## 6. Answers to the project questions

Short answers to the questions asked about the project. Each one says what **our demo does now** (everything here can be shown live) and what a **real production deployment** would need. Full answers, with "say this" lines, are in [`docs/VIVA-QA.md`](docs/VIVA-QA.md) ([PDF](docs/Project-Viva-QA.pdf)).

| Question | In our demo (now) | For production |
|---|---|---|
| **1. How are LLMs executed and trained?** | **Trained** by Meta on thousands of GPUs (pre-training + instruction tuning). We did **not** train it. We **execute** (inference) the pre-trained **Llama 3.2 3B** on the laptop with **Ollama**: PHP sends each prompt to `localhost:11434/api/chat` and gets a JSON answer. A 4-bit compressed copy (about 2 GB) runs on the CPU. | A GPU server, a larger model (Llama 3.1 8B/70B, Qwen 2.5), vLLM for many users, optional LoRA fine-tuning on confirmed investigations. |
| **2. How are agents developed?** | Six **role-based agents** in PHP (`includes/agents.php`). Each = a role prompt + its own input + output checking (evidence IDs must exist) + a rule fallback. An orchestrator runs them in order: interpret → correlate → retrieve → hypothesize → challenge → verify. | Agents with **tools** (query the SIEM, VirusTotal, IP reputation), an agent framework (LangGraph, AutoGen), protection against prompt injection hidden in logs. |
| **3. How is RAG used?** | In step 3, the evidence becomes a vector (`nomic-embed-text`, or keyword vectors offline) and is compared by **cosine similarity** with **30 MITRE ATT&CK techniques** and **past investigations** stored in MySQL. The best matches go into the prompts of steps 3 and 4. Every finished case is added back to memory, and technique weights adapt. | Full MITRE ATT&CK (600+ techniques), CVE/NVD and playbooks, in a real **vector database** (pgvector, Qdrant, Milvus). |
| **4. On which platform?** | **PHP 8 + MySQL** on **XAMPP** (Apache), HTML/CSS/JavaScript screens, **Ollama** for the LLM, **tesseract.js** for OCR, on a Windows laptop. No paid API, no data leaves the laptop. | Linux server with a GPU, HTTPS, Docker, connected to the company's SIEM (Splunk, Elastic, Sentinel, Wazuh). |
| **5. Application, app or website? What do we show?** | A **web application** used in a browser, running on a local server. Not a mobile app. We show the dashboard, six agents running live, the five verdicts, learning (memory, trajectories, contradictions), RAG search, the privacy scanner with image OCR, the LLM test, and uploading our own logs. | The same web application on a company server, with user roles, two-factor login, and cases created automatically from SIEM alerts. |
| **6. Why and when LLM and RAG?** | **Why:** signatures miss new attacks; the LLM reasons about unfamiliar behavior and explains it; RAG stops it inventing facts and lets the system learn without retraining. **When:** the LLM writes the findings in steps 1–6; RAG runs in step 3 and feeds step 4. The **verdict is calculated by rules** so it is repeatable; the LLM explains it. | Also use the LLM to summarize cases, draft incident reports and answer analysts' questions; track how often its findings are confirmed. |
| **7. Which area?** | **Cybersecurity**: threat hunting in a **Security Operations Center (SOC)**, focused on **zero-day attack detection**; plus **data privacy** (PII detection, breach checks). | Banks, hospitals, government, universities, IT companies and managed security providers. |
| **8. Where is the LLM implementation?** | `includes/llm.php` (talks to Ollama), `includes/agents.php` (the six agents' prompts), `includes/rag.php` (vector search), `config.php` (model names). Visible in the app: **View prompt sent to the LLM** under each step, and **System status → Ask the LLM**. | Same code pointed at a GPU server; prompt/answer logging for audit, retries and a job queue. |
| **9. Where are the datasets from?** | **Demo logs written by us** in the format of public datasets (CICIDS2017, LANL), small enough to explain live (`data/samples/`). Knowledge from **MITRE ATT&CK**. 7 starting memory cases, the breach list and the PII form are fictional. | The public datasets for evaluation (CICIDS2017, CSE-CIC-IDS2018, UNSW-NB15, LANL, OTRF Mordor) and the organization's own live logs; Have I Been Pwned for breaches. |
| **10. Where did we train our agents?** | **Not trained.** Agents are designed with prompts and code, developed on our laptops. The system **learns through memory**: case 1 is Novel, the same attack in case 2 becomes Known; false alarms are remembered; analyst decisions are stored; technique weights adjust. | Optional LoRA fine-tuning on a cloud GPU (Colab, Kaggle) using analyst-confirmed cases; scoring weights learned from labelled datasets. |
| **11. How did we get the LLM? Hugging Face?** | **Llama 3.2 3B Instruct** by Meta, published on **Hugging Face** as `meta-llama/Llama-3.2-3B-Instruct`. We downloaded the Ollama-packaged version of the same model with `ollama pull llama3.2:3b` (free, no API key). Embeddings: `nomic-embed-text` (also on Hugging Face). | A larger model downloaded from Hugging Face onto a GPU server, with its version, checksum and licence recorded. |

> **Be honest in the viva:** say "we use a pre-trained open-source LLM" (not "we trained an LLM"), "we designed role-based agents" (not "we trained agents"), and "the demo logs follow the format of CICIDS2017 and LANL" (not "we used CICIDS2017"). Our contribution is the framework: evidence-centric agents with an adversarial challenge, and the learning memory.

## 7. Project structure

```
cybersecurity/
├── index.php              Sign in
├── dashboard.php          Overview: stats, recent cases, alerts
├── new.php                Start an investigation (sample or CSV upload)
├── investigation.php      Live agent run (6 steps)
├── investigations.php     All investigations
├── evidence.php           Evidence fusion timeline
├── memory.php             Investigation memory (IEM)
├── trajectories.php       Novelty trajectories (BNT)
├── contradictions.php     Contradiction review (CGIR)
├── knowledge.php          Knowledge base and retrieval demo
├── privacy.php            Privacy scanner (text, image OCR, breach check)
├── system.php             Engine status, LLM test, reset
├── config.php             Database and Ollama settings
├── api/                   AJAX endpoints (agent step, PII scan, breach check, LLM test)
├── includes/              PHP logic: agents, RAG, LLM client, fusion, PII, layout
├── database/schema.sql    Table definitions (applied automatically)
├── data/samples/          5 demo log files (sample cards) + OCR test image
├── data/knowledge/        MITRE ATT&CK techniques for the knowledge base
├── data/breaches.json     Fictional breach list for the breach check
├── assets/                CSS, JavaScript, fonts, icon
└── docs/
    ├── HOW-IT-WORKS.md                 The project explained simply, with situations and the rules
    ├── ZeroHunt-Explained-Simply.pdf   Printable copy of HOW-IT-WORKS.md
    ├── VIVA-QA.md                      Answers to the viva questions (demo and production)
    ├── Project-Viva-QA.pdf             Printable copy of VIVA-QA.md
    ├── ZeroHunt-User-Guide.pdf         Every screen of the app with screenshots
    └── examples/                       Example CSVs for your own investigation
```

---

## 8. Troubleshooting

| Problem | Fix |
|---|---|
| **"Cannot connect to MySQL"** page | MySQL is not running. Start it in the XAMPP Control Panel. |
| MySQL will not start (port 3306 busy) | Another MySQL is running. Stop it, or change the port in XAMPP and set `DB_PORT` in `config.php`. |
| MySQL `root` has a password | Put it in `DB_PASS` in `config.php`. |
| Page shows PHP source code or 404 | The folder is not inside `C:\xampp\htdocs`, or Apache is not running. |
| Apache will not start (port 80 busy) | Skype/IIS uses port 80. Change Apache to port 8080 and open `http://localhost:8080/cybersecurity`. |
| Top bar says "Built-in reasoner" although Ollama is installed | Open the Ollama app, then check `ollama list` shows `llama3.2:3b`. Refresh **System status**. |
| Agent steps are very slow | The LLM runs on CPU. Use a smaller model or close Ollama for the built-in reasoner. |
| Image scan does nothing | OCR loads tesseract.js from the internet the first time. Check the connection. |
| Want a fresh start | **System status → Reset demo data** |

**Without XAMPP's Apache** (PHP only), you can also run the built-in PHP server from the project folder, with MySQL still running:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080
```

Then open http://127.0.0.1:8080.

---

## 9. Data sources

- **Sample logs** are written in the style of public research datasets (CICIDS2017, LANL authentication logs) and kept small so every step can be explained live. All hosts, users, IPs and domains are fictional.
- **Knowledge base**: technique descriptions based on [MITRE ATT&CK](https://attack.mitre.org/).
- **Breach list** and **personal information form** are fictional and made only for the demo.

## 10. Credits

- Fonts: IBM Plex Sans and IBM Plex Mono (SIL Open Font License, see `assets/fonts/OFL.txt`)
- OCR: [tesseract.js](https://github.com/naptha/tesseract.js) (Apache 2.0)
- LLM runtime: [Ollama](https://ollama.com); model: Llama 3.2 by Meta
- Threat knowledge: MITRE ATT&CK®
