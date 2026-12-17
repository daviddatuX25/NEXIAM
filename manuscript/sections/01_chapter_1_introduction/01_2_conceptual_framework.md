# Chapter 1: Introduction

## 1.2 Conceptual Framework of the Study

The conceptual framework presents NEXIAM through an Input–Process–Output (IPO) model. Inputs comprise applicant information, institutional admission parameters, and development resources. The team develops the role-governed admission-testing platform through Rapid Application Development (RAD) and evaluates user acceptance using the Technology Acceptance Model (TAM). Outputs include communication, role-based interfaces, operational records, and analytics for program matching and quota planning.

```mermaid
flowchart LR
    subgraph INPUT["INPUT"]
        direction TB
        subgraph SD["Applicant Data"]
            I1["• Applicant Profiles<br/>• Course Preferences<br/>• Admission Inquiries<br/>• Advisory Notes"]
        end
        subgraph IP["Institutional Parameters"]
            I2["• Program Quotas<br/>• Examination Venues<br/>• Role Permissions"]
        end
        subgraph DF["Development Foundations"]
            I3["• Automated Scoring Engine<br/>• TabFM Adapter<br/>• Conversational Framework<br/>• Cryptographic Logging"]
        end
    end

    subgraph PROCESS["PROCESS"]
        direction TB
        P1["<b>NEXIAM: A Role-Based College Admission<br/>Testing System for the Guidance and Registrar<br/>Offices at ISPSC Tagudin Campus</b>"]
    end

    subgraph OUTPUT["OUTPUT"]
        direction TB
        subgraph COMM["Communication"]
            O1["• Inquiry Replies<br/>• Status Notifications<br/>• Staff Coordination"]
        end
        subgraph RBI["Role-Based Interfaces"]
            O2["• Applicant Portal<br/>• Guidance Workbench<br/>• Registrar Dashboard<br/>• Dean View"]
        end
        subgraph OR["Operational Records"]
            O3["• Examination Schedules<br/>• Official Result Sheets<br/>• Admission Clearances<br/>• Chained Audit Trails"]
        end
        subgraph AR["Analytics and Reports"]
            O4["• Program Match Dashboards<br/>• Quota Utilization Reports"]
        end
    end

    INPUT ==> PROCESS ==> OUTPUT
```

**Figure 1. IPO Diagram**

