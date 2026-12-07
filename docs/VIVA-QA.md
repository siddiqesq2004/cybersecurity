# Viva questions and answers

**Multi-Agent Retrieval-Augmented Threat Hunting Framework for Zero-Day Attack Detection Using LLMs**

These are the questions the project team asked, answered for the review and the viva. Every answer has three parts:

- **Say this:** a short answer you can say in your own words.
- **In our demo:** exactly what the current ZeroHunt application does. Everything here can be shown live.
- **For production:** what a real organization would need on top, if the project were deployed for real.

Never claim the production part is already built. Examiners respect "this is what we built, and this is what a real deployment would add".

## Contents

1. [How are LLMs executed and trained?](#1-how-are-llms-executed-and-trained)
2. [How are the agents developed?](#2-how-are-the-agents-developed)
3. [How is RAG technology used?](#3-how-is-rag-technology-used)
4. [On which platform are we implementing this?](#4-on-which-platform-are-we-implementing-this)
5. [Is this an application, an app or a website? What do we show?](#5-is-this-an-application-an-app-or-a-website-what-do-we-show)
6. [Why and when do we use the LLM and RAG?](#6-why-and-when-do-we-use-the-llm-and-rag)
7. [In which area are we implementing the project?](#7-in-which-area-are-we-implementing-the-project)
8. [Where is the implementation of the LLM?](#8-where-is-the-implementation-of-the-llm)
9. [Where did we take the datasets from?](#9-where-did-we-take-the-datasets-from)
10. [Where did we train our agents?](#10-where-did-we-train-our-agents)
11. [How did we get the LLM? Is it downloaded from Hugging Face?](#11-how-did-we-get-the-llm-is-it-downloaded-from-hugging-face)
12. [Quick answer sheet](#12-quick-answer-sheet)
13. [Key terms](#13-key-terms)
14. [Tips for answering honestly](#14-tips-for-answering-honestly)

---

## 1. How are LLMs executed and trained?

### Say this

> "Training an LLM is done once, by the company that releases it, on thousands of GPUs. We did not train one. We use Meta's pre-trained open-source model **Llama 3.2 (3 billion parameters)** and **execute** it on our own laptop with a free tool called **Ollama**. Our PHP code sends a prompt to it and gets the answer back. This is called inference."

### Training (done by Meta, not by us)

| Stage | What happens | Who does it |
|---|---|---|
| **Pre-training** | The model reads trillions of words (books, websites, code) and learns to predict the next word. Needs thousands of GPUs for weeks. | Meta |
| **Instruction tuning** | The model is taught to follow instructions and answer like an assistant (the "Instruct" version). | Meta |
| **Fine-tuning (optional)** | A small extra training on domain data (for example with LoRA) to specialise the model. | **Not done** in our project. Possible future work. |

### Execution (done by us)

**Comparison:** training is like a student studying for years; execution is the student answering a question in the exam. We only "ask questions".

### In our demo

1. **Ollama** runs on the laptop as a background service at `http://127.0.0.1:11434`.
2. It holds the model `llama3.2:3b`, a **4-bit compressed (quantized)** copy of about 2 GB, so it fits in normal laptop memory and runs on the CPU (a GPU makes it faster).
3. For each agent step, our PHP code (`includes/llm.php`, function `llm_chat`) sends an HTTP request to Ollama's `/api/chat` endpoint with:
   - a **system prompt** (the agent's role and rules),
   - a **user prompt** (the evidence and earlier findings),
   - `format: json` so the answer comes back as structured JSON,
   - `temperature: 0.2` so answers are focused and consistent.
4. The answer is saved in MySQL and shown on screen. Click **View prompt sent to the LLM** under any step to show the exact prompt.
5. **If Ollama is not running**, a built-in rule-based reasoner answers instead, so the demo never breaks. The top bar shows which one is active.

You can show it live on **System status → Ask the LLM**, which sends a test question and displays the answer and the response time.

### For production

- Run the model on a **GPU server** (for example an NVIDIA card with 16–24 GB of memory), not a laptop, so each step takes 1–3 seconds instead of 10–60.
- Use a larger model for better reasoning: **Llama 3.1 8B** or **Qwen 2.5 7B** on one GPU, or 70B-class models on bigger servers. In our code this is a one-line change (`LLM_MODEL` in `config.php`).
- For many users at once, a serving engine such as **vLLM** handles parallel requests better than Ollama.
- Optionally **fine-tune with LoRA** on labelled security investigations (on a cloud GPU such as Google Colab or Kaggle), then load the result into the same setup.

---

## 2. How are the agents developed?

### Say this

> "Agents are not trained. Each agent is **code plus a role prompt**: a PHP function that collects the right input, gives the LLM one specific job, checks its answer, and passes the result to the next agent. An orchestrator runs the six agents in order."

**Agent = role prompt + its own input + output checking + (LLM or rules)**

**Comparison:** the same actor plays different characters depending on the script. Here the same LLM plays six roles, because each agent gets a different script (system prompt).

### In our demo

All six agents are in `includes/agents.php` (function `run_step`). The browser calls them one by one through `api/step.php`, which is why you see the steps appear live.

| # | Agent | Its input | Its job | Output |
|---|---|---|---|---|
| 1 | Evidence interpretation | All log events | Explain what is suspicious in each event | Findings with evidence IDs (EV-…) |
| 2 | Behavioral correlation | Events in time order | Link events into one chain | "A → B → C, within 4 minutes" |
| 3 | Contextual retrieval | Evidence + **vector search results** | Decide which retrieved techniques and past cases are relevant | Closest MITRE techniques and past cases with similarity scores |
| 4 | Threat hypothesis (ECTHA) | Outputs of agents 1–3 | Build one attack theory, each claim backed by evidence | Hypothesis + chain of MITRE techniques |
| 5 | Adversarial challenge | The hypothesis + evidence | Argue **against** it: propose innocent explanations and test them | Each explanation: holds / refuted |
| 6 | Verification | Everything above + memory matches | Score confidence and novelty, give the verdict | Novel / Known / Rejected / Uncertain |

How an agent is built, step by step (example: agent 5):

1. **Role prompt:** *"You are the Adversarial Challenge agent. Your job is to argue AGAINST the attack hypothesis. Propose the 2 or 3 strongest benign explanations, then test each one against the evidence…"*
2. **Input:** the hypothesis from agent 4 and the evidence lines.
3. **Output format:** the LLM must answer in a fixed JSON shape, for example `{"challenges": [{"claim": ..., "holds": false, "refs": [...]}]}`.
4. **Checking:** the code keeps only evidence IDs that really exist (so the LLM cannot invent evidence) and falls back to rules if the answer is broken.
5. **Hand-over:** the result is saved and becomes input for agent 6.

**Important design choice:** the final verdict (agent 6) is **calculated by rules** from the evidence and memory, and the LLM only writes the explanation. That keeps verdicts repeatable and stops the LLM from inventing a result. The rules are explained in [HOW-IT-WORKS.md, section 11](HOW-IT-WORKS.md#11-the-rules-behind-the-built-in-reasoner).

### For production

- Give agents **tools**: query the SIEM for more logs, look up a hash on VirusTotal, check an IP's reputation, read the CMDB (asset list). Then agents can collect evidence themselves instead of only reading what they were given.
- Use an agent framework (for example **LangGraph**, **AutoGen** or **CrewAI**) for branching, retries and parallel agents.
- **Guard against prompt injection:** attackers can write text into logs ("ignore previous instructions…"). Production agents must treat log text strictly as data.
- Measure each agent's quality on labelled cases and improve the prompts.

---

## 3. How is RAG technology used?

### Say this

> "RAG means **look up first, then answer**. Before the agents reason, the retrieval agent turns the evidence into a vector and searches two stores: the **MITRE ATT&CK** knowledge base and our own **investigation memory** of past cases. The closest matches are added to the LLM's prompt. Every finished case is added back to memory, so retrieval improves with every investigation."

**Comparison:** an open-book exam. The LLM is handed the right pages of the handbook and the old case files before it answers, so it does not guess.

### In our demo

1. **Knowledge stored:**
   - **30 MITRE ATT&CK techniques** (`data/knowledge/mitre_attack.json`), each with its ID, name, tactic and description.
   - **Investigation memory**: every finished case (7 historical cases are pre-loaded, and each demo case is added).
2. **Embedding:** each item is converted into a vector (a list of numbers that captures meaning):
   - with Ollama: the **`nomic-embed-text`** embedding model,
   - without Ollama: a 512-number keyword vector (feature hashing), so the demo still works.
3. **Storage:** vectors are stored in **MySQL** (as JSON) next to the text.
4. **Search (agent 3):** the evidence of the new case becomes a vector, and **cosine similarity** is computed against every stored item in PHP (`includes/rag.php`). The top 3 techniques and top 3 past cases are returned with their scores.
5. **Augmentation:** these matches are added to the prompts of agents 3 and 4.
6. **Learning:** after the verdict, the case is saved to memory with its vector, and technique **weights** go up (+0.08) for confirmed attacks and down (−0.08) for false alarms. Knowledge search ranks by similarity adjusted by weight (**adaptive retrieval**).

You can show RAG live on the **Knowledge base** page: type `rundll32 loads unsigned dll then reads lsass` and see the ranked techniques and past cases with similarity scores. The clearest demo is **case 2**, where retrieval finds case 1 in memory and the verdict becomes Known.

### For production

- The **full MITRE ATT&CK** set (600+ techniques and sub-techniques, imported from MITRE's STIX data), **CVE/NVD** vulnerability descriptions, vendor advisories and internal playbooks, split into small chunks.
- A real **vector database** (for example **pgvector**, **Qdrant**, **Milvus** or **Chroma**) instead of computing similarity in PHP, so millions of items can be searched in milliseconds.
- **Re-ranking** of search results and regular updates of the knowledge when MITRE releases new versions.

---

## 4. On which platform are we implementing this?

### Say this

> "It is a web application built with **PHP and MySQL** on **XAMPP**, with a local LLM through **Ollama**. Everything runs on a Windows laptop, fully offline except for the OCR library."

### In our demo

| Part | Technology |
|---|---|
| Operating system | Windows laptop (also works on Linux/macOS with PHP and MySQL) |
| Web server | **Apache** (from XAMPP) |
| Server-side language | **PHP 8** |
| Database | **MySQL / MariaDB**, created automatically on first visit |
| Screens | HTML, CSS and JavaScript (no framework) |
| LLM runtime | **Ollama** with `llama3.2:3b` |
| Embedding model | `nomic-embed-text` through Ollama |
| OCR (image reading) | **tesseract.js**, running inside the browser |
| Knowledge base | MITRE ATT&CK techniques (JSON file loaded into MySQL) |

PHP talks to the LLM with simple HTTP requests to `localhost:11434`. **No paid API, no API key, and no data leaves the laptop.**

### For production

- A **Linux server** (or cloud VM) with a **GPU** for the LLM, a production web server (Nginx/Apache with **HTTPS**), and a managed database.
- Integration with the organization's **SIEM** (Splunk, Elastic, Microsoft Sentinel or Wazuh) to receive logs automatically.
- **Docker** containers for easy deployment, backups, and monitoring.

---

## 5. Is this an application, an app or a website? What do we show?

### Say this

> "It is a **web-based application**: it runs on a local web server and is used through a browser. It is not a mobile app and not a public website."

**Why a web application?** Security teams work at desks on multiple screens; a browser-based console needs no installation on each computer and is the usual format for security tools (SIEM and SOC dashboards are web applications too).

### What we show in the review

| # | Screen | What it proves |
|---|---|---|
| 1 | **Overview** | Dashboard: cases, zero-days found, false alarms rejected, risk gauge, alerts |
| 2 | **New investigation** → 5 sample cases | The six agents working live, each claim linked to evidence |
| 3 | Case 1 → **Novel** | Zero-day detection: no signature matched |
| 4 | Case 2 → **Known** | Learning: recognized from memory of case 1 |
| 5 | Case 3 → **Rejected** | False alarms are suppressed |
| 6 | Case 5 → **Uncertain** → **Contradictions** | When agents disagree, a human decides |
| 7 | **Investigation memory**, **Novelty trajectories**, **Knowledge base** | How the system learns over time; RAG search |
| 8 | **Evidence fusion** | Logs from 5 sources combined into one timeline |
| 9 | **Privacy scanner** | Personal data found and masked in text and in an uploaded image (OCR); breach check |
| 10 | **System status → Ask the LLM** | The LLM really runs on the laptop |
| 11 | **Upload your own CSV** | It works on new data, not only the samples |

The full demo order is in the [README](../README.md#4-demo-script-for-the-project-review), the story behind each case is in [HOW-IT-WORKS.md](HOW-IT-WORKS.md#7-the-five-demo-cases-as-stories), and every screen is shown in [ZeroHunt-User-Guide.pdf](ZeroHunt-User-Guide.pdf).

### For production

- The same web application, deployed on a company server with HTTPS, accessible to the security team over the internal network.
- Real user accounts with roles (analyst, senior analyst, admin) and two-factor login.
- Automatic case creation from SIEM alerts instead of manual upload, plus notifications (email, Slack/Teams).

---

## 6. Why and when do we use the LLM and RAG?

### Say this

> "**Why:** signature-based tools only catch known attacks. An LLM can reason about unfamiliar behavior and explain it in plain language, but alone it can invent facts. **RAG grounds it** in real attack knowledge and our own past cases, and lets the system learn without retraining. **When:** the LLM is used in the reasoning steps; RAG is used in the retrieval step and feeds the hypothesis."

### Why the LLM

- **Reasoning about new behavior:** it can explain *why* a sequence of events is suspicious even if it has never seen this exact attack.
- **Plain-language explanations:** analysts get readable findings instead of raw scores.
- **Adversarial thinking:** it can propose innocent explanations for agent 5 to test.

### Why RAG

- **Grounding:** an LLM alone may "hallucinate" (invent facts). RAG gives it real MITRE techniques and real past cases.
- **Learning without retraining:** retraining an LLM is expensive; adding a case to memory is instant.
- **Up-to-date knowledge:** new techniques can be added to the knowledge base at any time.

### When: step by step in our demo

| Step | LLM used? | RAG used? |
|---|---|---|
| Evidence fusion (combining logs) | No: normal code | No |
| 1. Evidence interpretation | **Yes**: explains each event | No |
| 2. Behavioral correlation | **Yes**: describes the chain | No |
| 3. Contextual retrieval | **Yes**: judges the retrieved items | **Yes**: vector search over MITRE and memory |
| 4. Threat hypothesis | **Yes**: writes the attack theory | **Yes**: uses the retrieved techniques |
| 5. Adversarial challenge | **Yes**: proposes and tests innocent explanations | No |
| 6. Verification | **Yes**, for the explanation only. The verdict is calculated by rules | Uses memory matches from step 3 |
| Saving to memory | No: the case's events are stored with a vector | **Yes**: stored for future searches |
| Privacy scanner | No: pattern rules and OCR | No |

Without Ollama, steps 1–6 use the built-in rule-based reasoner, and RAG uses keyword vectors.

### For production

- Use the LLM also to **summarize** cases into memory, **draft incident reports**, and **answer analysts' questions** about a case (chat).
- Add **evaluation**: track how often the LLM's findings are confirmed by analysts, and alert if quality drops.

---

## 7. In which area are we implementing the project?

### Say this

> "**Cybersecurity**, specifically **threat hunting** in a **Security Operations Center (SOC)**, with a focus on **zero-day attack detection**. A supporting module covers **data privacy** (finding personal data and breached accounts)."

### In our demo

- **Domain:** cybersecurity → threat hunting and intrusion detection → zero-day (previously unknown) attacks.
- **Users:** SOC analysts, the people who watch a company's network for attacks.
- **Data:** logs from five sources: process, endpoint, authentication (logins), network, and threat intelligence.
- **Scenarios:** a finance workstation attack, password guessing on a VPN, a backup job false alarm, and a developer script that needs a human decision.
- **Supporting area:** data privacy: detecting PII (email, phone, card, Aadhaar, PAN, SSN, passport, date of birth, IP) in text and images, and breach checks.

### For production

Any organization with a network and a security team: **banks** and financial services, **hospitals**, **government** offices, **universities**, **IT companies** and **managed security service providers (MSSPs)** who watch many clients. In India, it supports obligations such as CERT-In incident reporting and the DPDP Act 2023 (personal data protection).

---

## 8. Where is the implementation of the LLM?

### Say this

> "The LLM implementation is in our PHP code, in `includes/llm.php` and `includes/agents.php`. The model runs locally in Ollama; our code sends it each agent's prompt and receives a JSON answer. You can see it live in the app: every agent step shows the exact prompt, and System status has a button to test the LLM."

### In our demo: the path of one request

```
Investigation page (browser)
   │  asks for step N
   ▼
api/step.php  ──►  includes/agents.php (run_step)
                      │  builds the role prompt + evidence + retrieved knowledge
                      ▼
                   includes/llm.php (llm_chat)
                      │  HTTP POST http://127.0.0.1:11434/api/chat
                      ▼
                   Ollama → llama3.2:3b on the laptop
                      │  JSON answer
                      ▼
                   checked (evidence IDs must exist) → saved in MySQL → shown on screen
```

### How to set it up

```powershell
ollama pull llama3.2:3b
```

```powershell
ollama pull nomic-embed-text
```

Then open **System status**: Ollama, the LLM model and the embedding model show as ready, and the top bar shows `llama3.2:3b via Ollama`.

### Where to point in the code

| File | What it does |
|---|---|
| `config.php` | Which model to use (`LLM_MODEL`, `EMBED_MODEL`) and the Ollama address |
| `includes/llm.php` | Talks to Ollama: checks it is running, sends prompts (`llm_chat`), gets embeddings (`embed`) |
| `includes/agents.php` | The six agents: their prompts, inputs, output checking and rule fallback |
| `includes/rag.php` | Vector search over the knowledge base and memory |
| `api/llm_test.php` | The **Ask the LLM** test button |

### For production

- The same structure, pointed at a GPU server (`OLLAMA_URL` in `config.php`), or an OpenAI-compatible endpoint served by vLLM.
- **Logging and monitoring** of every prompt and answer for audit, timeouts and retries, and a queue so many investigations can run at once.

---

## 9. Where did we take the datasets from?

### Say this

> "Our **demo** uses five small log files we wrote ourselves, in the same format as public research datasets such as **CICIDS2017** and **LANL**, so every step can be explained live. The attack knowledge comes from **MITRE ATT&CK**. For a full evaluation, the public datasets themselves would be used."

### In our demo

| Data | Source | Where in the project |
|---|---|---|
| 5 investigation log sets (5–9 events each) | **Written by us**, modelled on the event types in CICIDS2017 (network attacks) and LANL (logins, processes, DNS). All hosts, users and IPs are fictional. | `data/samples/*.csv` |
| 2 extra examples for the upload feature | Written by us | `docs/examples/*.csv` |
| 30 attack techniques | **MITRE ATT&CK** (free, public), descriptions summarized | `data/knowledge/mitre_attack.json` |
| 7 historical investigations in memory | Written by us, to give the system starting experience | `includes/seed.php` |
| Breach list | Fictional, made for the demo | `data/breaches.json` |
| Personal information form (OCR test) | Fictional, made for the demo | `data/samples/personal_information_form.png` |

**Why small, hand-made samples?** Real datasets have millions of rows. For a live review, each case must run in seconds and every step must be explainable on screen.

### For production (and for a full research evaluation)

All of these are free and public:

| Dataset | Published by | Contains |
|---|---|---|
| **CICIDS2017**, **CSE-CIC-IDS2018** | Canadian Institute for Cybersecurity, University of New Brunswick | Network traffic with labelled attacks |
| **UNSW-NB15** | UNSW Canberra, Australia | Network traffic with modern attack types |
| **LANL Comprehensive Cyber-Security Events** | Los Alamos National Laboratory, USA | Logins, processes, network flows and DNS from a real network |
| **OTRF Security Datasets (Mordor)** | Open Threat Research Forge, GitHub | Windows logs recorded while running real attack techniques |
| **MITRE ATT&CK** (full) | MITRE Corporation | All techniques, as STIX data |
| **NVD / CVE** | NIST, USA | Known vulnerabilities |
| **Have I Been Pwned** | Troy Hunt | Real breach data (API) for the breach check |

**How "zero-day" detection would be evaluated:** a real zero-day cannot be downloaded. The standard method is to **hide one attack family** from the knowledge base and memory, run its logs, and check whether the system flags it as **Novel**. Measured with precision, recall and false-alarm rate.

In a real deployment, the data is the organization's **own live logs** (from Sysmon, Windows Event Logs, firewalls, Zeek, EDR tools), collected by the SIEM.

---

## 10. Where did we train our agents?

### Say this

> "Our agents are **not trained** like machine-learning classifiers. They are **designed** with role prompts and code, and run on a pre-trained LLM. What improves over time is the **investigation memory**: every finished case is stored and retrieved for the next one. So the system **learns from experience without retraining**."

### In our demo: how it "learns" without training

1. **Investigation memory (IEM):** every verdict is stored with a vector. Example: case 1 is **Novel**; the same attack in case 2 is recognized as **Known** because retrieval finds case 1 (similarity 0.56).
2. **False alarms are remembered:** case 3 (backup job) is suppressed because a similar false alarm is in memory.
3. **Adaptive weights:** MITRE techniques that helped confirm an attack gain weight (+0.08); those that led to false alarms lose weight (−0.08).
4. **Analyst decisions:** resolving a contradiction stores the human decision in memory.
5. **Novelty trajectories:** each case adds a point to the host's novelty history.

**Where was it developed?** On our own laptops: code written in a code editor, run on XAMPP and tested in the browser. No GPU and no cloud were needed.

### For production

- **Fine-tuning (optional):** collect thousands of analyst-confirmed investigations, then fine-tune the LLM with **LoRA** on a cloud GPU (Google Colab, Kaggle, or a company GPU server), and load it into Ollama or vLLM.
- **Learned scoring:** replace the hand-set rule points with weights learned from labelled datasets (for example logistic regression on CICIDS2017 / LANL features).
- **Feedback loop:** every analyst decision becomes training data for the next model version.

---

## 11. How did we get the LLM? Is it downloaded from Hugging Face?

### Say this

> "We use **Llama 3.2 3B Instruct**, an open-source model by **Meta**. The original model is published on **Hugging Face** as `meta-llama/Llama-3.2-3B-Instruct`. We downloaded it through **Ollama** with one command, `ollama pull llama3.2:3b`, which gives a compressed version ready to run on a laptop. It runs locally, so no security data leaves our machine."

### In our demo

| Item | Detail |
|---|---|
| Model | **Llama 3.2 3B Instruct** by Meta (3 billion parameters) |
| Original publication | Hugging Face: `meta-llama/Llama-3.2-3B-Instruct` (needs accepting Meta's licence) |
| How we downloaded it | `ollama pull llama3.2:3b` from the **Ollama model library**, which hosts a ready-to-run, 4-bit compressed version (about 2 GB) |
| Embedding model | `nomic-embed-text` by Nomic AI (also on Hugging Face as `nomic-ai/nomic-embed-text-v1.5`), downloaded with `ollama pull nomic-embed-text` (about 270 MB) |
| Licence | Llama 3.2 Community Licence: free to use, including commercially, under Meta's conditions |
| Cost | Free. No API key, no subscription |

So the honest answer is: **the model comes from Meta and is published on Hugging Face; we downloaded the Ollama-packaged version of the same model.** Ollama can also run a model file directly from Hugging Face (`ollama run hf.co/<user>/<repository>`) if a specific GGUF file is needed.

**Why Llama 3.2 3B?** It is small enough to run on a normal student laptop without a GPU, but still follows instructions and produces JSON reliably. **Why local?** Security logs are sensitive; sending them to an online chatbot would leak company data.

### For production

- A larger model from Hugging Face on a GPU server: **Llama 3.1 8B / 70B Instruct**, **Qwen 2.5 7B/14B**, or **Mistral** models; or a security-tuned model.
- Download the exact version, record its **checksum** and licence, and pin it, so results are reproducible and the model cannot change silently.

---

## 12. Quick answer sheet

| Question | One-line answer |
|---|---|
| How are LLMs executed and trained? | Trained by Meta on huge GPU clusters; we only **execute** (inference) the pre-trained Llama 3.2 3B locally with Ollama. |
| How are agents developed? | Six role-based agents in PHP: each is a role prompt + input + output checking, run in order by an orchestrator. |
| How is RAG used? | The evidence is turned into a vector and compared with MITRE ATT&CK and past investigations; the best matches go into the prompt; every case is added back. |
| Platform? | PHP + MySQL on XAMPP (Apache), Ollama for the LLM, tesseract.js for OCR, on a Windows laptop. |
| App or website? | A **web application** used in a browser, running on a local server. |
| Why and when LLM and RAG? | LLM to reason about and explain new behavior; RAG to ground it in real knowledge and memory. LLM in steps 1–6, RAG in steps 3–4. |
| Which area? | Cybersecurity: threat hunting in a SOC, zero-day detection; plus data privacy. |
| Where is the LLM implemented? | `includes/llm.php` and `includes/agents.php`, calling Ollama's API on `localhost:11434`. |
| Datasets? | Demo: small logs we wrote in the format of CICIDS2017 / LANL, plus MITRE ATT&CK. Production: the public datasets and the organization's own logs. |
| Where are agents trained? | Not trained. Designed with prompts and code; the system learns through investigation memory. |
| Is the LLM from Hugging Face? | The model (Meta's Llama 3.2 3B Instruct) is published on Hugging Face; we downloaded the Ollama version of it with `ollama pull llama3.2:3b`. |

---

## 13. Key terms

| Term | Simple meaning |
|---|---|
| Zero-day attack | A new attack that no security tool has a signature for |
| LLM | Large Language Model: an AI that understands and writes text |
| Inference | Using an already-trained model to get answers |
| Quantization | Compressing a model (for example to 4-bit numbers) so it fits on a laptop |
| Agent | An LLM (or rule set) given one job, with its own instructions and inputs |
| Orchestrator | The code that runs the agents in order and passes results along |
| RAG | Retrieval-Augmented Generation: look up relevant knowledge first, then let the LLM answer |
| Embedding / vector | A list of numbers representing the meaning of a text, so similar texts can be found |
| Cosine similarity | A score from 0 to 1 for how similar two vectors are |
| ECTHA | Evidence-Centric Threat Hypothesis Assembly: an attack theory where every claim points to evidence |
| IEM | Investigation Evolution Memory: stores every past investigation as reusable experience |
| BNT | Behavioral Novelty Trajectory: tracks how unusual a host's behavior becomes over many cases |
| CGIR | Contradiction-Guided Investigation Refinement: disagreements between agents go to an analyst |
| SOC | Security Operations Center: the team that monitors an organization's security |
| SIEM | The system that collects all logs in a company (Splunk, Elastic, Sentinel, Wazuh) |
| MITRE ATT&CK | A public catalogue of attacker techniques |
| False positive | A false alarm |
| PII | Personally Identifiable Information |
| OCR | Reading text from an image |
| Ollama | Free software to download and run LLMs on your own computer |
| Hugging Face | The main website where AI models and datasets are published |
| Fine-tuning / LoRA | Extra training of a model for a specific domain; LoRA is a cheap way to do it |

---

## 14. Tips for answering honestly

- Say **"we use a pre-trained open-source LLM"**, never "we trained an LLM".
- Say **"we designed role-based agents"**, never "we trained the agents".
- Say **"the demo uses sample logs in the format of CICIDS2017 and LANL"**, never "we used the CICIDS2017 dataset", unless you have actually run it.
- Say **"the verdict is calculated by rules, and the LLM explains it"**: it is a strength, because the verdict is repeatable.
- If Ollama is not running during the review, say so: **"the built-in reasoner is answering; with Ollama, the same steps are answered by Llama 3.2"**, and show System status.
- **Our contribution** is the framework: evidence-centric agents with an adversarial challenge (ECTHA), and the learning memory (IEM, BNT, CGIR). It is not the LLM itself.

**References from the project abstract**

- Fourati, L. C., Awad, M., Ben Ali, M., & Jaafar, W. (2026). Large language models for cyberattack defense: a critical survey. *Knowledge and Information Systems*, 68(1), 113.
- Almorjan, A., Basheri, M., Almasre, M., & Alkhozae, M. (2025). Cyber Threat Detection and Mitigation on Social Media Using LLMs: A Systematic Review. *SEEDA-CECNSM 2025*, IEEE.
- Nikolov, G., Debatty, T., & Mees, W. (2020). Evaluation of a multi-agent anomaly-based advanced persistent threat detection framework. *INTERNET 2020*.
