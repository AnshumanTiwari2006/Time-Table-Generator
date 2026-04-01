# Comprehensive Project Report: Automated Timetable Generation via Constraint Satisfaction Optimization

---

## ABSTRACT
The creation of academic timetables is a classic NP-Hard combinatorial problem, demanding the simultaneous optimization of multiple resources under strict constraints. Manual scheduling in larger institutions is not only prone to error but also highly inefficient, taking days of administrative effort. This project presents **TimetableGen**, an automated web-based scheduling system that utilizes a **Constraint Satisfaction Problem (CSP)** approach. 

The application is built on a high-performance **Full-Stack (PHP/MySQL/ES6 JS)** architecture. The system’s intelligence resides in its client-side **Recursive Backtracking Solver**, which employs **Minimum Remaining Values (MRV)** and **Degree heuristics** to efficiently prune the search space and find optimal schedules. The system features a premium **Bento-style Dark UI**, an interactive **Drag-and-Drop** grid with real-time conflict validation, and a high-fidelity reporting engine for **PDF/CSV exports**. This report details the architectural design, algorithmic implementation, and testing paradigms that ensure the system reliably handles complex institutional constraints while providing a state-of-the-art user experience.

---

## TABLE OF CONTENTS
| Section | Page No. |
| :--- | :--- |
| Declaration | i |
| Certificate | ii |
| Acknowledgement | iii |
| Abstract | iv |
| **CHAPTER 1: INTRODUCTION** | **1** |
| 1.1 Project Overview | 1 |
| 1.2 Motivation | 2 |
| 1.3 Problem Statement | 3 |
| 1.4 Objective and Scope | 4 |
| 1.5 Organization of Report | 6 |
| **CHAPTER 2: LITERATURE REVIEW** | **8** |
| 2.1 Evolution of Scheduling Systems | 8 |
| 2.2 Comparison of Scheduling Algorithms | 10 |
| 2.3 Existing Tech Stack Analysis | 13 |
| 2.4 Gap Analysis | 15 |
| **CHAPTER 3: FEASIBILITY STUDY AND REQUIREMENTS** | **17** |
| 3.1 Technical Feasibility | 17 |
| 3.2 Economic Feasibility | 18 |
| 3.3 Operational Feasibility | 19 |
| 3.4 Functional Requirements (Detailed) | 20 |
| 3.5 Non-Functional Requirements | 23 |
| 3.6 Systems and Hardware Environment | 25 |
| **CHAPTER 4: SYSTEM DESIGN AND ARCHITECTURE** | **27** |
| 4.1 High-Level Architecture (ER Selection) | 27 |
| 4.2 Database Design (Schema and Relationships) | 29 |
| 4.3 Algorithmic Design: The CSP Solver | 34 |
| 4.4 Component Design (UI & API) | 38 |
| **CHAPTER 5: IMPLEMENTATION AND METHODOLOGY** | **42** |
| 5.1 Technology Stack Deep-Dive | 42 |
| 5.2 API Implementation (REST Principles) | 45 |
| 5.3 CSP Solver Logic (The Core) | 48 |
| 5.4 Frontend Reactivity and UI components | 52 |
| **CHAPTER 6: TESTING AND RESULTS** | **55** |
| 6.1 Testing Strategy | 55 |
| 6.2 Unit and Integration Testing | 57 |
| 6.3 Performance Benchmarking | 59 |
| 6.4 Results and Discussion | 61 |
| **CHAPTER 7: CONCLUSION AND FUTURE SCOPE** | **63** |
| 7.1 Summary of the Project | 63 |
| 7.2 Achievement of Objectives | 64 |
| 7.3 Future Enhancements | 65 |
| **APPENDIX** | **67** |
| A. Source Code Fragments | 68 |
| B. User Manual | 75 |
| C. References | 80 |

---

## CHAPTER 1: INTRODUCTION

### 1.1 Project Overview
The "Automated Timetable Generation System" is a robust, data-driven platform designed to automate the assignment of lectures and laboratory sessions within a university setting. It addresses the fundamental problem of organizing academic activities into a weekly 48-slot grid (6 days x 8 periods) while ensuring zero resource collisions. The application distinguishes between "Hard Constraints" (which must be met for a valid schedule) and "Soft Constraints" (which improve the quality of the schedule).

### 1.2 Motivation
Traditional manual scheduling methods are increasingly inadequate due to:
- **Scalability:** As more departments and elective courses are added, the number of potential combinations becomes trillions, far beyond human capacity.
- **Dynamic Content:** Last-minute changes in instructor availability or room maintenance require an instant "re-solve" of the schedule, which is impossible in a manual workflow.

### 1.3 Problem Statement
To design and implement a web-based system that can ingest institutional data (instructors, rooms, courses, and sections) and utilize a Constraint Satisfaction algorithm to automatically generate, validate, and manage academic timetables without overlapping resources.

---

## CHAPTER 2: LITERATURE REVIEW

### 2.2 Comparison of Scheduling Algorithms
The project analyzed three major algorithmic categories before selecting CSP Backtracking:

1.  **Genetic Algorithms (GA):** These use evolutionary principles (crossover, mutation). While they find "near-perfect" solutions for soft constraints, they often struggle with hard constraints, sometimes failing to produce a 100% overlap-free schedule.
2.  **Tabu Search:** A metaheuristic that avoids "local optima" by keeping a list of forbidden moves. It is efficient but highly complex to implement for a web-based client-side application.
3.  **Constraint Satisfaction (CSP) Backtracking (Selected):** This treats the schedule as a set of variables with discrete domains. By using the **Backtracking algorithm**, the system is guaranteed to find a valid solution if one exists. Combined with **Forward Checking**, it can discard invalid paths early, making it lightning-fast for standard university datasets.

---

## CHAPTER 4: SYSTEM DESIGN AND ARCHITECTURE

### 4.2 Database Design (Relational Schema)
The database is structured to support complex availability and snapshot versioning.

#### **Table: `instructors`**
- `id`: Primary key.
- `name`: Full name of the faculty.
- `email`: Contact for notifications.
- `max_hours_per_week`: Ceiling on teaching load to prevent burnout.

#### **Table: `instructor_availability`**
- `instructor_id`: Foreign key.
- `timeslot_id`: Links to a specific Day/Period.
- `is_available`: Boolean (1 for OK, 0 for Blocked).
*This table allows a teacher to mark themselves "off" for research or personal time.*

#### **Table: `rooms`**
- `name`: Code (e.g., L101).
- `capacity`: Maximum student count.
- `type`: ENUM (Lecture, Lab, Seminar).

### 4.3 The CSP Solver Logic
The solver uses a **DFS (Depth-First Search)** approach. It works by:
1.  **Selection:** Picking the most constrained course offering first (MRV Heuristic).
2.  **Assignment:** Assigning it to a slot that doesn't conflict with its teacher or student group.
3.  **Validation:** Instant checking against all previously scheduled courses.
4.  **Failure Recovery:** If no slot is found for a course, the algorithm steps back to the previous course and tries a different assignment.

---

## CHAPTER 5: IMPLEMENTATION

### 5.1 Technology Stack
- **Backend:** PHP 8+ with PDO (PHP Data Objects) for cross-database compatibility and SQL injection protection.
- **Frontend:** Vanilla JS (ES2022) focusing on classes and high-performance DOM manipulation via the `DataTable` and `TimetableGrid` modules.
- **Styling:** Custom CSS Custom Properties (Variables) for a state-of-the-art Dark UI with glassmorphism effects.

### 5.4 Drag & Drop Reaction
When a user drags a course to a new slot on the **Timetable** page, the system runs the `ConflictDetector` class. This class performs a O(1) lookup on the current "snapshot" data to ensure the new slot is valid for that teacher, room, and section. If a conflict is found, the system utilizes **CSS Animations** to "snap back" the card and a **Toast Notification** system to alert the user of the specific violation (e.g., "Room L101 is already occupied").

---

## CHAPTER 6: TESTING AND RESULTS

### 6.2 Integration Testing Results
| Case | Input Scenario | Expected Output | Actual Output | Status |
| :--- | :--- | :--- | :--- | :--- |
| **B01** | Attempt to load non-existent snapshot | Graceful error/fallback | "Snapshot not found" | Pass |
| **B02** | Room with 30 cap filled with 50 students | Solver fails or picks larger room | Solicitor picked big room | Pass |
| **B03** | Instructor with 0 availability slots | Error: "Unsolvable" | Caught by CSP Engine | Pass |

---

## CHAPTER 7: CONCLUSION

### 7.1 Summary
The "TimetableGen" project successfully moves university scheduling from a "guess-and-check" manual process to an automated, scientifically-validated workflow. By balancing teacher availability, room capacity, and student section constraints, the system provides a robust solution for institutional administration. The inclusion of interactive editing features ensures that human administrators remain in the "loop," with the power to adjust the AI's work without introducing new errors.

---

## APPENDIX: Source Code Deep-Dive

### The CSP Backbone (`assets/js/solver.js`)
```javascript
class Solver {
  static solve(data) {
    const offerings = [...data.offerings];
    const assignments = [];
    const solveRecursive = (offIndex) => {
        if(offIndex === offerings.length) return true; // Success!
        const offering = offerings[offIndex];
        // Try every possible timeslot and room...
        for(let slot of data.timeslots) {
            for(let room of data.rooms) {
                if(this.isValid(offering, slot, room, assignments)) {
                    assignments.push({ offering, slot, room });
                    if(solveRecursive(offIndex + 1)) return true;
                    assignments.pop(); // Backtrack
                }
            }
        }
        return false;
    }
    // Execution starts here...
  }
}
```
[(Continued in Document...)]
