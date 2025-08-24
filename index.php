<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>To-Do List</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3B82F6',
                        secondary: '#6B7280',
                        success: '#10B981',
                        danger: '#EF4444',
                        warning: '#F59E0B'
                    },
                    backdropBlur: {
                        xs: '2px',
                    }
                }
            }
        }
    </script>

    <script>
        // 페이지 로드 시 오늘 날짜 표시
        document.addEventListener('DOMContentLoaded', function() {
            updateCurrentDate();
            loadTodosForCurrentDate();
            setupEventListeners();
        });

        // 전역 변수
        let currentSelectedDate = new Date();
        let currentDisplayMonth = new Date(); // 캘린더에 표시할 월
        let todos = JSON.parse(localStorage.getItem('todos')) || {};
        let focusedDateIndex = -1; // 현재 포커스된 날짜의 인덱스
        let calendarDates = []; // 캘린더에 표시된 날짜들을 저장하는 배열

        // 현재 날짜를 표시하는 함수
        function updateCurrentDate() {
            const today = new Date();
            const year = today.getFullYear();
            const month = today.getMonth() + 1; // getMonth()는 0부터 시작
            const date = today.getDate();
            const day = today.getDay(); // 0: 일요일, 1: 월요일, ...

            // 요일 배열
            const dayNames = ['일요일', '월요일', '화요일', '수요일', '목요일', '금요일', '토요일'];
            
            // 현재 선택된 날짜를 오늘로 설정
            currentSelectedDate = new Date();
            currentDisplayMonth = new Date(); // 캘린더 월도 오늘로 설정
            
            // DOM 요소가 존재하는지 확인 후 업데이트
            const currentDateElement = document.getElementById('currentDate');
            const currentDayElement = document.getElementById('currentDay');
            
            if (currentDateElement) {
                currentDateElement.textContent = `${year}년 ${month}월 ${date}일`;
            }
            
            if (currentDayElement) {
                currentDayElement.textContent = dayNames[day];
            }
            
            // 캘린더 업데이트
            updateCalendar();
        }

        // 날짜를 문자열로 변환하는 함수 (YYYY-MM-DD 형식)
        function formatDateKey(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        // 날짜를 한국어 형식으로 표시하는 함수
        function formatDateDisplay(date) {
            const year = date.getFullYear();
            const month = date.getMonth() + 1;
            const day = date.getDate();
            const dayNames = ['일요일', '월요일', '화요일', '수요일', '목요일', '금요일', '토요일'];
            const dayName = dayNames[date.getDay()];
            
            return {
                date: `${year}년 ${month}월 ${day}일`,
                day: dayName
            };
        }

        // 할 일을 로컬 스토리지에 저장하는 함수
        function saveTodo(todoText, date) {
            const dateKey = formatDateKey(date);
            
            if (!todos[dateKey]) {
                todos[dateKey] = [];
            }
            
            const newTodo = {
                id: Date.now(),
                text: todoText,
                completed: false,
                createdAt: new Date().toISOString()
            };
            
            todos[dateKey].push(newTodo);
            localStorage.setItem('todos', JSON.stringify(todos));
            
            return newTodo;
        }

        // 특정 날짜의 할 일을 로드하는 함수
        function loadTodosForDate(date) {
            const dateKey = formatDateKey(date);
            return todos[dateKey] || [];
        }

        // 현재 선택된 날짜의 할 일을 화면에 표시하는 함수
        function loadTodosForCurrentDate() {
            const todosForDate = loadTodosForDate(currentSelectedDate);
            displayTodos(todosForDate);
            updateStatistics();
            updateDateDisplay();
            // updateCalendar(); // 캘린더도 업데이트 - 무한 루프 방지를 위해 제거
        }

        // 할 일 목록을 화면에 표시하는 함수
        function displayTodos(todosList) {
            const todoListContainer = document.getElementById('todoList');
            const emptyState = document.getElementById('emptyState');
            
            // 요소가 존재하는지 확인
            if (!todoListContainer || !emptyState) {
                console.error('필요한 DOM 요소를 찾을 수 없습니다.');
                return;
            }
            
            if (todosList.length === 0) {
                // 할 일이 없을 때
                todoListContainer.innerHTML = '';
                emptyState.classList.remove('hidden');
            } else {
                // 할 일이 있을 때
                emptyState.classList.add('hidden');
                
                todoListContainer.innerHTML = todosList.map(todo => `
                    <div class="todo-item flex items-center gap-3 p-4 bg-white/10 backdrop-blur-sm rounded-lg border border-white/20 transition-all duration-300 hover:bg-white/20 hover:shadow-lg hover:scale-[1.02] group ${todo.completed ? 'completed' : ''}" data-todo-id="${todo.id}">
                        <input type="checkbox" class="w-5 h-5 text-blue-400 rounded focus:ring-blue-400 focus:ring-2 focus:ring-offset-0" ${todo.completed ? 'checked' : ''} onchange="toggleTodoComplete(${todo.id})">
                        <span class="flex-1 text-white font-medium group-hover:text-blue-100 transition-colors duration-200 ${todo.completed ? 'line-through text-gray-300' : ''}">${todo.text}</span>
                        <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                            <button class="text-blue-300 hover:text-blue-200 transition-colors duration-200 p-1 rounded hover:bg-white/10" onclick="editTodo(${todo.id})">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="text-red-300 hover:text-red-200 transition-colors duration-200 p-1 rounded hover:bg-white/10" onclick="deleteTodo(${todo.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `).join('');
            }
        }

        // 통계 업데이트 함수
        function updateStatistics() {
            // 선택된 날짜의 할 일만 가져오기
            const todosForSelectedDate = loadTodosForDate(currentSelectedDate);
            const totalCount = todosForSelectedDate.length;
            const completedCount = todosForSelectedDate.filter(todo => todo.completed).length;
            const pendingCount = totalCount - completedCount;
            
            // 선택된 날짜 통계 업데이트
            const totalElement = document.getElementById('totalCount');
            const completedElement = document.getElementById('completedCount');
            const pendingElement = document.getElementById('pendingCount');
            
            if (totalElement) totalElement.textContent = totalCount;
            if (completedElement) completedElement.textContent = completedCount;
            if (pendingElement) pendingElement.textContent = pendingCount;
            
            // 전체 통계 업데이트
            const allTodos = Object.values(todos).flat();
            const totalAllCount = allTodos.length;
            const completedAllCount = allTodos.filter(todo => todo.completed).length;
            const pendingAllCount = totalAllCount - completedAllCount;
            
            const totalAllElement = document.getElementById('totalAllCount');
            const completedAllElement = document.getElementById('completedAllCount');
            const pendingAllElement = document.getElementById('pendingAllCount');
            
            if (totalAllElement) totalAllElement.textContent = totalAllCount;
            if (completedAllElement) completedAllElement.textContent = completedAllCount;
            if (pendingAllElement) pendingAllElement.textContent = pendingAllCount;
            
            // 통계 섹션의 날짜 정보 업데이트
            updateStatsDateInfo();
        }

        // 통계 섹션의 날짜 정보를 업데이트하는 함수
        function updateStatsDateInfo() {
            const statsDateInfo = document.getElementById('statsDateInfo');
            if (!statsDateInfo) return;
            
            const today = new Date();
            const isToday = isSameDate(currentSelectedDate, today);
            
            if (isToday) {
                statsDateInfo.textContent = '오늘 날짜의 할 일 현황';
                statsDateInfo.className = 'text-sm text-green-200 font-medium';
            } else {
                const dateInfo = formatDateDisplay(currentSelectedDate);
                statsDateInfo.textContent = `${dateInfo.date} (${dateInfo.day}) 할 일 현황`;
                statsDateInfo.className = 'text-sm text-blue-200 font-medium';
            }
        }

        // 날짜 표시 업데이트 함수
        function updateDateDisplay() {
            const dateInfo = formatDateDisplay(currentSelectedDate);
            const currentDateElement = document.getElementById('currentDate');
            const currentDayElement = document.getElementById('currentDay');
            
            if (currentDateElement) currentDateElement.textContent = dateInfo.date;
            if (currentDayElement) currentDayElement.textContent = dateInfo.day;
        }

        // 할 일 완료 상태 토글 함수
        function toggleTodoComplete(todoId) {
            const dateKey = formatDateKey(currentSelectedDate);
            const todo = todos[dateKey].find(t => t.id === todoId);
            
            if (todo) {
                todo.completed = !todo.completed;
                localStorage.setItem('todos', JSON.stringify(todos));
                loadTodosForCurrentDate();
            }
        }

        // 할 일 삭제 함수
        function deleteTodo(todoId) {
            const dateKey = formatDateKey(currentSelectedDate);
            todos[dateKey] = todos[dateKey].filter(t => t.id !== todoId);
            localStorage.setItem('todos', JSON.stringify(todos));
            loadTodosForCurrentDate();
        }

        // 할 일 편집 함수
        function editTodo(todoId) {
            const dateKey = formatDateKey(currentSelectedDate);
            const todo = todos[dateKey].find(t => t.id === todoId);
            
            if (todo) {
                const editInput = document.getElementById('editInput');
                const editModal = document.getElementById('editModal');
                
                editInput.value = todo.text;
                editInput.dataset.todoId = todoId;
                editModal.classList.remove('hidden');
                
                // 모달 애니메이션
                setTimeout(() => {
                    document.getElementById('modalContent').classList.remove('scale-95', 'opacity-0');
                }, 10);
            }
        }

        // 완료된 할 일 삭제 함수
        function clearCompletedTodos() {
            const dateKey = formatDateKey(currentSelectedDate);
            if (todos[dateKey]) {
                todos[dateKey] = todos[dateKey].filter(todo => !todo.completed);
                localStorage.setItem('todos', JSON.stringify(todos));
                loadTodosForCurrentDate();
            }
        }

        // 모든 할 일 삭제 함수
        function clearAllTodos() {
            if (confirm('정말로 모든 할 일을 삭제하시겠습니까?')) {
                const dateKey = formatDateKey(currentSelectedDate);
                if (todos[dateKey]) {
                    delete todos[dateKey];
                    localStorage.setItem('todos', JSON.stringify(todos));
                    loadTodosForCurrentDate();
                }
            }
        }

        // 이벤트 리스너 설정 함수
        function setupEventListeners() {
            // 할 일 추가 버튼
            document.getElementById('addTodoBtn').addEventListener('click', addTodo);
            
            // Enter 키로 할 일 추가
            document.getElementById('todoInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    addTodo();
                }
            });
            
            // 날짜 이동 버튼들
            document.getElementById('prevDateBtn').addEventListener('click', () => changeDate(-1));
            document.getElementById('nextDateBtn').addEventListener('click', () => changeDate(1));
            document.getElementById('todayBtn').addEventListener('click', goToToday);
            
            // 월 이동 버튼들
            document.getElementById('prevMonthBtn').addEventListener('click', () => changeMonth(-1));
            document.getElementById('nextMonthBtn').addEventListener('click', () => changeMonth(1));
            
            // 편집 모달 버튼들
            document.getElementById('cancelEditBtn').addEventListener('click', closeEditModal);
            document.getElementById('saveEditBtn').addEventListener('click', saveEditedTodo);
            
            // 필터 버튼들
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const filter = this.dataset.filter;
                    applyFilter(filter);
                });
            });
            
            // 액션 버튼들
            document.getElementById('clearCompletedBtn').addEventListener('click', clearCompletedTodos);
            document.getElementById('clearAllBtn').addEventListener('click', clearAllTodos);
        }

        // 할 일 추가 함수
        function addTodo() {
            const input = document.getElementById('todoInput');
            const todoText = input.value.trim();
            
            if (todoText) {
                saveTodo(todoText, currentSelectedDate);
                input.value = '';
                loadTodosForCurrentDate();
                
                // 입력 필드에 포커스
                input.focus();
            }
        }

        // 날짜 변경 함수
        function changeDate(direction) {
            currentSelectedDate.setDate(currentSelectedDate.getDate() + direction);
            loadTodosForCurrentDate();
            updateCalendar(); // 캘린더 업데이트
        }

        // 오늘로 돌아가기 함수
        function goToToday() {
            currentSelectedDate = new Date();
            currentDisplayMonth = new Date(); // 캘린더 월도 오늘로 설정
            loadTodosForCurrentDate();
            updateCalendar(); // 캘린더 업데이트
        }

        // 편집 모달 닫기 함수
        function closeEditModal() {
            const editModal = document.getElementById('editModal');
            const modalContent = document.getElementById('modalContent');
            
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                editModal.classList.add('hidden');
            }, 300);
        }

        // 편집된 할 일 저장 함수
        function saveEditedTodo() {
            const editInput = document.getElementById('editInput');
            const todoId = parseInt(editInput.dataset.todoId);
            const newText = editInput.value.trim();
            
            if (newText) {
                const dateKey = formatDateKey(currentSelectedDate);
                const todo = todos[dateKey].find(t => t.id === todoId);
                
                if (todo) {
                    todo.text = newText;
                    localStorage.setItem('todos', JSON.stringify(todos));
                    loadTodosForCurrentDate();
                    closeEditModal();
                }
            }
        }

        // 필터 적용 함수
        function applyFilter(filter) {
            // 필터 버튼 활성 상태 변경
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            const todosForDate = loadTodosForDate(currentSelectedDate);
            let filteredTodos = todosForDate;
            
            if (filter === 'pending') {
                filteredTodos = todosForDate.filter(todo => !todo.completed);
            } else if (filter === 'completed') {
                filteredTodos = todosForDate.filter(todo => todo.completed);
            }
            
            displayTodos(filteredTodos);
        }

        // 캘린더를 업데이트하는 함수
        function updateCalendar() {
            const calendarGrid = document.getElementById('calendarGrid');
            const currentMonthElement = document.getElementById('currentMonth');
            
            if (!calendarGrid || !currentMonthElement) return;
            
            const year = currentDisplayMonth.getFullYear();
            const month = currentDisplayMonth.getMonth();
            
            // 월 표시 업데이트
            currentMonthElement.textContent = `${year}년 ${month + 1}월`;
            
            // 해당 월의 첫 번째 날과 마지막 날
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const startDate = new Date(firstDay);
            startDate.setDate(startDate.getDate() - firstDay.getDay()); // 일요일부터 시작
            
            let calendarHTML = '';
            calendarDates = []; // 날짜 배열 초기화
            
            // 6주치 날짜 생성 (42개 셀)
            for (let week = 0; week < 6; week++) {
                for (let day = 0; day < 7; day++) {
                    const currentDate = new Date(startDate);
                    currentDate.setDate(startDate.getDate() + (week * 7) + day);
                    
                    const isCurrentMonth = currentDate.getMonth() === month;
                    const isToday = isSameDate(currentDate, new Date());
                    const isSelected = isSameDate(currentDate, currentSelectedDate);
                    const hasTodos = hasTodosForDate(currentDate);
                    
                    let cellClass = 'p-2 text-center text-sm font-medium rounded-lg cursor-pointer transition-all duration-200 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2 focus:ring-offset-transparent ';
                    
                    if (!isCurrentMonth) {
                        cellClass += 'text-gray-500';
                    } else if (isToday) {
                        cellClass += 'bg-gradient-to-r from-yellow-400 to-orange-400 text-white font-bold';
                    } else if (isSelected) {
                        cellClass += 'bg-gradient-to-r from-blue-400 to-purple-400 text-white font-bold';
                    } else if (hasTodos) {
                        cellClass += 'text-green-300 font-medium';
                    } else {
                        cellClass += 'text-white';
                    }
                    
                    // 할 일이 있는 날짜에 점 표시
                    const todoIndicator = hasTodos ? '<div class="w-1 h-1 bg-green-400 rounded-full mx-auto mt-1"></div>' : '';
                    
                    const dateIndex = week * 7 + day;
                    calendarDates.push(currentDate);
                    
                    calendarHTML += `
                        <div class="${cellClass}" 
                             tabindex="0"
                             data-date-index="${dateIndex}"
                             onclick="selectDateFromCalendar('${currentDate.toISOString()}')"
                             onkeydown="handleCalendarKeydown(event, ${dateIndex})"
                             onfocus="handleCalendarFocus(${dateIndex})"
                             onblur="handleCalendarBlur(${dateIndex})">
                            ${currentDate.getDate()}
                            ${todoIndicator}
                        </div>
                    `;
                }
            }
            
            calendarGrid.innerHTML = calendarHTML;
            
            // 선택된 날짜의 인덱스를 찾아서 포커스 설정
            const selectedIndex = calendarDates.findIndex(date => isSameDate(date, currentSelectedDate));
            if (selectedIndex !== -1) {
                focusedDateIndex = selectedIndex;
                const selectedElement = calendarGrid.querySelector(`[data-date-index="${selectedIndex}"]`);
                if (selectedElement) {
                    selectedElement.focus();
                }
            }
        }

        // 두 날짜가 같은지 확인하는 함수
        function isSameDate(date1, date2) {
            return date1.getFullYear() === date2.getFullYear() &&
                   date1.getMonth() === date2.getMonth() &&
                   date1.getDate() === date2.getDate();
        }

        // 특정 날짜에 할 일이 있는지 확인하는 함수
        function hasTodosForDate(date) {
            const dateKey = formatDateKey(date);
            return todos[dateKey] && todos[dateKey].length > 0;
        }

        // 캘린더에서 날짜를 선택하는 함수
        function selectDateFromCalendar(dateString) {
            const selectedDate = new Date(dateString);
            currentSelectedDate = selectedDate;
            
            // 선택된 날짜의 인덱스를 찾아서 포커스 설정
            const selectedIndex = calendarDates.findIndex(date => isSameDate(date, selectedDate));
            if (selectedIndex !== -1) {
                focusedDateIndex = selectedIndex;
                
                // 선택된 날짜에 포커스 설정
                const calendarGrid = document.getElementById('calendarGrid');
                if (calendarGrid) {
                    const selectedElement = calendarGrid.querySelector(`[data-date-index="${selectedIndex}"]`);
                    if (selectedElement) {
                        selectedElement.focus();
                    }
                }
            }
            
            loadTodosForCurrentDate();
            updateCalendar(); // 캘린더 시각적 표시 업데이트
        }

        // 월을 변경하는 함수
        function changeMonth(direction) {
            currentDisplayMonth.setMonth(currentDisplayMonth.getMonth() + direction);
            updateCalendar();
        }

        // 캘린더 키보드 네비게이션 핸들러
        function handleCalendarKeydown(event, dateIndex) {
            event.preventDefault();
            
            const calendarGrid = document.getElementById('calendarGrid');
            if (!calendarGrid) return;
            
            let nextIndex = -1;
            
            switch (event.key) {
                case 'ArrowLeft':
                    // 왼쪽으로 이동 (이전 날짜)
                    nextIndex = dateIndex - 1;
                    // 주의 시작(일요일)이면 이전 주의 토요일로 이동
                    if (dateIndex % 7 === 0) {
                        nextIndex = dateIndex + 6;
                    }
                    break;
                    
                case 'ArrowRight':
                    // 오른쪽으로 이동 (다음 날짜)
                    nextIndex = dateIndex + 1;
                    // 주의 끝(토요일)이면 다음 주의 일요일로 이동
                    if (dateIndex % 7 === 6) {
                        nextIndex = dateIndex - 6;
                    }
                    break;
                    
                case 'ArrowUp':
                    // 위로 이동 (이전 주)
                    nextIndex = dateIndex - 7;
                    break;
                    
                case 'ArrowDown':
                    // 아래로 이동 (다음 주)
                    nextIndex = dateIndex + 7;
                    break;
                    
                case 'Enter':
                case ' ':
                    // Enter 또는 Space 키로 날짜 선택
                    event.preventDefault();
                    if (calendarDates[dateIndex]) {
                        selectDateFromCalendar(calendarDates[dateIndex].toISOString());
                    }
                    return;
                    
                case 'Home':
                    // 현재 주의 첫 번째 날짜로 이동
                    nextIndex = Math.floor(dateIndex / 7) * 7;
                    break;
                    
                case 'End':
                    // 현재 주의 마지막 날짜로 이동
                    nextIndex = Math.floor(dateIndex / 7) * 7 + 6;
                    break;
                    
                case 'PageUp':
                    // 이전 달로 이동
                    changeMonth(-1);
                    return;
                    
                case 'PageDown':
                    // 다음 달로 이동
                    changeMonth(1);
                    return;
                    
                default:
                    return; // 다른 키는 무시
            }
            
            // 유효한 인덱스 범위 내에서만 이동
            if (nextIndex >= 0 && nextIndex < calendarGrid.children.length) {
                const nextElement = calendarGrid.children[nextIndex];
                if (nextElement && nextElement.tabIndex === 0) {
                    // 다음 날짜로 포커스 이동
                    nextElement.focus();
                    focusedDateIndex = nextIndex;
                    
                    // 화살표 키로 이동한 경우에도 날짜 선택 및 업데이트
                    if (calendarDates[nextIndex]) {
                        // 현재 선택된 날짜를 새로운 날짜로 변경
                        currentSelectedDate = new Date(calendarDates[nextIndex]);
                        
                        // 할 일 목록, 통계, 날짜 표시 업데이트
                        loadTodosForCurrentDate();
                        
                        // 캘린더 다시 그리기 (선택된 날짜 표시 업데이트)
                        updateCalendar();
                    }
                }
            }
        }
        
        // 캘린더 포커스 핸들러
        function handleCalendarFocus(dateIndex) {
            focusedDateIndex = dateIndex;
            
            // 포커스된 날짜를 시각적으로 강조
            const calendarGrid = document.getElementById('calendarGrid');
            if (calendarGrid) {
                // 모든 날짜 셀에서 포커스 스타일 제거
                calendarGrid.querySelectorAll('[data-date-index]').forEach(cell => {
                    cell.classList.remove('ring-4', 'ring-yellow-300');
                });
                
                // 현재 포커스된 셀에 강조 스타일 추가 (선택된 날짜가 아닌 경우에만)
                const focusedElement = calendarGrid.querySelector(`[data-date-index="${dateIndex}"]`);
                if (focusedElement) {
                    const focusedDate = calendarDates[dateIndex];
                    const isSelected = isSameDate(focusedDate, currentSelectedDate);
                    
                    // 선택된 날짜가 아닌 경우에만 노란색 링 표시
                    if (!isSelected) {
                        focusedElement.classList.add('ring-4', 'ring-yellow-300');
                    }
                }
            }
        }
        
        // 캘린더 블러 핸들러
        function handleCalendarBlur(dateIndex) {
            // 포커스 스타일 제거
            const calendarGrid = document.getElementById('calendarGrid');
            if (calendarGrid) {
                const focusedElement = calendarGrid.querySelector(`[data-date-index="${dateIndex}"]`);
                if (focusedElement) {
                    focusedElement.classList.remove('ring-4', 'ring-yellow-300');
                }
            }
            
            // 포커스가 완전히 벗어났을 때만 인덱스 초기화
            setTimeout(() => {
                if (!document.activeElement || !document.activeElement.closest('#calendarGrid')) {
                    focusedDateIndex = -1;
                }
            }, 100);
        }
    </script>
</head>
<body class="bg-gradient-to-br from-purple-900 via-blue-900 to-indigo-900 min-h-screen relative overflow-x-hidden">
    <!-- 배경 애니메이션 요소들 -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-gradient-to-br from-pink-500/30 to-purple-600/30 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-gradient-to-tr from-blue-500/30 to-cyan-600/30 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s;"></div>
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-gradient-to-r from-yellow-500/20 to-orange-600/20 rounded-full blur-3xl animate-pulse" style="animation-delay: 4s;"></div>
    </div>

    <div class="container mx-auto px-4 py-8 max-w-2xl relative z-10">
        <!-- 헤더 섹션 -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-4 mb-4">
                <div class="relative">
                    <i class="fas fa-check-circle text-6xl text-transparent bg-clip-text bg-gradient-to-r from-green-400 to-emerald-400 drop-shadow-lg"></i>
                    <div class="absolute -top-2 -right-2 w-6 h-6 bg-gradient-to-r from-yellow-400 to-orange-400 rounded-full flex items-center justify-center text-xs text-white font-bold shadow-lg">
                        <i class="fas fa-star"></i>
                    </div>
                </div>
                <div class="text-center">
                    <h1 class="text-6xl font-black text-transparent bg-clip-text bg-gradient-to-r from-white via-blue-200 via-purple-200 to-pink-200 mb-2 drop-shadow-2xl tracking-wider">
                        TASK
                    </h1>
                    <div class="text-2xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-300 to-purple-300 tracking-wide">
                        MASTER
                    </div>
                </div>
                <div class="relative">
                    <i class="fas fa-rocket text-6xl text-transparent bg-clip-text bg-gradient-to-r from-pink-400 to-purple-400 drop-shadow-lg"></i>
                    <div class="absolute -bottom-2 -left-2 w-5 h-5 bg-gradient-to-r from-blue-400 to-cyan-400 rounded-full flex items-center justify-center text-xs text-white font-bold shadow-lg animate-pulse">
                        <i class="fas fa-bolt"></i>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center justify-center gap-3 mb-3">
                <div class="w-16 h-0.5 bg-gradient-to-r from-transparent via-blue-400 to-transparent"></div>
                <i class="fas fa-sparkles text-blue-300 text-lg animate-pulse"></i>
                <div class="w-16 h-0.5 bg-gradient-to-r from-transparent via-purple-400 to-transparent"></div>
            </div>
            
            <p class="text-blue-100 text-lg font-medium drop-shadow-md max-w-md mx-auto leading-relaxed">
                <i class="fas fa-lightbulb text-yellow-300 mr-2"></i>
                일정을 관리하고 목표를 달성해보세요!
                <i class="fas fa-lightbulb text-yellow-300 ml-2"></i>
            </p>
        </div>

        <!-- 입력 폼 섹션 -->
        <div class="glass-card p-6 mb-6">
            <!-- 날짜 선택기 -->
            <div class="flex items-center justify-center gap-4 mb-4">
                <button 
                    id="prevDateBtn"
                    class="p-2 text-blue-200 hover:text-white transition-colors duration-200 hover:bg-white/10 rounded-lg group"
                    title="이전 날짜"
                >
                    <i class="fas fa-chevron-left w-6 h-6 transform group-hover:scale-110 transition-transform duration-200"></i>
                </button>
                
                <div class="text-center">
                    <div class="flex items-center justify-center gap-2 mb-1">
                        <i class="fas fa-calendar-alt text-blue-300 text-lg"></i>
                        <div class="text-2xl font-bold text-white" id="currentDate">2024년 1월 15일</div>
                    </div>
                    <div class="text-sm text-blue-200 font-medium" id="currentDay">월요일</div>
                </div>
                
                <button 
                    id="nextDateBtn"
                    class="p-2 text-blue-200 hover:text-white transition-colors duration-200 hover:bg-white/10 rounded-lg group"
                    title="다음 날짜"
                >
                    <i class="fas fa-chevron-right w-6 h-6 transform group-hover:scale-110 transition-transform duration-200"></i>
                </button>
            </div>
            
            <!-- 월 이동 버튼 -->
            <div class="flex items-center justify-center gap-4 mb-4">
                <button 
                    id="prevMonthBtn"
                    class="p-2 text-blue-200 hover:text-white transition-colors duration-200 hover:bg-white/10 rounded-lg group"
                    title="이전 달"
                >
                    <i class="fas fa-chevron-left w-5 h-5 transform group-hover:scale-110 transition-transform duration-200"></i>
                </button>
                
                <div class="text-center">
                    <div class="text-xl font-bold text-white" id="currentMonth">2024년 1월</div>
                </div>
                
                <button 
                    id="nextMonthBtn"
                    class="p-2 text-blue-200 hover:text-white transition-colors duration-200 hover:bg-white/10 rounded-lg group"
                    title="다음 달"
                >
                    <i class="fas fa-chevron-right w-5 h-5 transform group-hover:scale-110 transition-transform duration-200"></i>
                </button>
            </div>
            
            <!-- 캘린더 -->
            <div class="mb-4">
                <div class="grid grid-cols-7 gap-1 mb-2">
                    <div class="text-center text-sm font-medium text-blue-300 py-2">일</div>
                    <div class="text-center text-sm font-medium text-blue-300 py-2">월</div>
                    <div class="text-center text-sm font-medium text-blue-300 py-2">화</div>
                    <div class="text-center text-sm font-medium text-blue-300 py-2">수</div>
                    <div class="text-center text-sm font-medium text-blue-300 py-2">목</div>
                    <div class="text-center text-sm font-medium text-blue-300 py-2">금</div>
                    <div class="text-center text-sm font-medium text-blue-300 py-2">토</div>
                </div>
                <div id="calendarGrid" class="grid grid-cols-7 gap-1">
                    <!-- 캘린더 날짜들이 여기에 동적으로 생성됩니다 -->
                </div>
                
                <!-- 키보드 단축키 안내 -->
                <div class="text-center mt-3 text-xs text-blue-200/70">
                    <span class="mr-4"><i class="fas fa-keyboard mr-1"></i>화살표 키로 이동</span>
                    <span class="mr-4"><i class="fas fa-enter mr-1"></i>Enter로 선택</span>
                    <span><i class="fas fa-page-up mr-1"></i>PgUp/PgDn으로 월 변경</span>
                </div>
            </div>
            
            <!-- 오늘 버튼 -->
            <div class="flex justify-center mb-4">
                <button 
                    id="todayBtn"
                    class="px-4 py-2 bg-gradient-to-r from-green-500/20 to-emerald-500/20 text-green-200 font-medium rounded-full border border-green-400/30 hover:from-green-500/30 hover:to-emerald-500/30 hover:text-green-100 transition-all duration-300 transform hover:scale-105 flex items-center gap-2"
                >
                    <i class="fas fa-home text-green-300"></i>
                    오늘로 돌아가기
                </button>
            </div>
            
            <div class="flex gap-3">
                <div class="flex-1 relative">
                    <i class="fas fa-plus absolute left-3 top-1/2 transform -translate-y-1/2 text-blue-300 text-sm"></i>
                    <input 
                        type="text" 
                        id="todoInput"
                        placeholder="할 일을 입력하세요..." 
                        class="w-full pl-10 pr-4 py-3 bg-white/20 backdrop-blur-sm border border-white/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition-all duration-300 text-white placeholder-blue-200 font-medium"
                    >
                </div>
                <button 
                    id="addTodoBtn"
                    class="px-6 py-3 bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold rounded-lg hover:from-blue-600 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2 focus:ring-offset-transparent transition-all duration-300 transform hover:scale-105 hover:shadow-lg shadow-md flex items-center gap-2"
                >
                    <i class="fas fa-plus"></i>
                    추가
                </button>
            </div>
        </div>

        <!-- 통계 섹션 -->
        <div class="glass-card p-4 mb-6">
            <!-- 선택된 날짜 통계 -->
            <div class="mb-6">
                <div class="text-center mb-4">
                    <div class="inline-flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 bg-gradient-to-br from-blue-500/20 to-purple-500/20 rounded-lg flex items-center justify-center border border-blue-400/30">
                            <i class="fas fa-chart-line text-lg text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-purple-400"></i>
                        </div>
                        <h3 class="text-xl font-bold text-white">선택된 날짜 통계</h3>
                    </div>
                    <p class="text-xs text-blue-200/80" id="statsDateInfo">오늘 날짜의 할 일 현황</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- 전체 할 일 -->
                    <div class="relative group">
                        <div class="absolute inset-0 bg-gradient-to-br from-blue-500/10 to-cyan-500/10 rounded-xl blur-lg group-hover:blur-xl transition-all duration-500"></div>
                        <div class="relative glass-card p-4 rounded-xl border border-blue-400/20 hover:border-blue-400/40 transition-all duration-300 transform hover:scale-105 hover:shadow-xl">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-blue-500/30 to-cyan-500/30 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-list-ul text-sm text-blue-300"></i>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-blue-200/60 font-medium">전체</div>
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-cyan-400 mb-1" id="totalCount">0</div>
                                <div class="text-xs text-blue-200/80 font-medium">할 일</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-blue-400/20">
                                <div class="flex items-center justify-center gap-1 text-xs text-blue-200/60">
                                    <i class="fas fa-info-circle text-xs"></i>
                                    <span>선택된 날짜 기준</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 진행중인 할 일 -->
                    <div class="relative group">
                        <div class="absolute inset-0 bg-gradient-to-br from-yellow-500/10 to-orange-500/10 rounded-xl blur-lg group-hover:blur-xl transition-all duration-500"></div>
                        <div class="relative glass-card p-4 rounded-xl border border-yellow-400/20 hover:border-yellow-400/40 transition-all duration-300 transform hover:scale-105 hover:shadow-xl">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-yellow-500/30 to-orange-500/30 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-clock text-sm text-yellow-300"></i>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-yellow-200/60 font-medium">진행중</div>
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 to-orange-400 mb-1" id="pendingCount">0</div>
                                <div class="text-xs text-yellow-200/80 font-medium">할 일</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-yellow-400/20">
                                <div class="flex items-center justify-center gap-1 text-xs text-yellow-200/60">
                                    <i class="fas fa-hourglass-half text-xs"></i>
                                    <span>아직 완료되지 않음</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 완료된 할 일 -->
                    <div class="relative group">
                        <div class="absolute inset-0 bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-xl blur-lg group-hover:blur-xl transition-all duration-500"></div>
                        <div class="relative glass-card p-4 rounded-xl border border-green-400/20 hover:border-green-400/40 transition-all duration-300 transform hover:scale-105 hover:shadow-xl">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-green-500/30 to-emerald-500/30 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-check-circle text-sm text-green-300"></i>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-green-200/60 font-medium">완료</div>
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-green-400 to-emerald-400 mb-1" id="completedCount">0</div>
                                <div class="text-xs text-green-200/80 font-medium">할 일</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-green-400/20">
                                <div class="flex items-center justify-center gap-1 text-xs text-green-200/60">
                                    <i class="fas fa-trophy text-xs"></i>
                                    <span>달성 완료!</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 구분선 -->
            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-white/10"></div>
                </div>
                <div class="relative flex justify-center">
                    <div class="px-3 bg-gradient-to-br from-purple-900 via-blue-900 to-indigo-900">
                        <div class="w-6 h-6 bg-gradient-to-br from-purple-500/30 to-pink-500/30 rounded-full flex items-center justify-center border border-purple-400/30">
                            <i class="fas fa-globe text-purple-300 text-xs"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 전체 통계 -->
            <div>
                <div class="text-center mb-4">
                    <div class="inline-flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 bg-gradient-to-br from-purple-500/20 to-pink-500/20 rounded-lg flex items-center justify-center border border-purple-400/30">
                            <i class="fas fa-globe-americas text-lg text-transparent bg-clip-text bg-gradient-to-r from-purple-400 to-pink-400"></i>
                        </div>
                        <h3 class="text-xl font-bold text-white">전체 통계</h3>
                    </div>
                    <p class="text-xs text-purple-200/80">모든 날짜의 할 일 현황</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- 전체 할 일 -->
                    <div class="relative group">
                        <div class="absolute inset-0 bg-gradient-to-br from-purple-500/10 to-pink-500/10 rounded-xl blur-lg group-hover:blur-xl transition-all duration-500"></div>
                        <div class="relative glass-card p-4 rounded-xl border border-purple-400/20 hover:border-purple-400/40 transition-all duration-300 transform hover:scale-105 hover:shadow-xl">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-purple-500/30 to-pink-500/30 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-layer-group text-sm text-purple-300"></i>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-purple-200/60 font-medium">전체</div>
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-purple-400 to-pink-400 mb-1" id="totalAllCount">0</div>
                                <div class="text-xs text-purple-200/80 font-medium">할 일</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-purple-400/20">
                                <div class="flex items-center justify-center gap-1 text-xs text-purple-200/60">
                                    <i class="fas fa-calendar-alt text-xs"></i>
                                    <span>모든 날짜</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 진행중인 할 일 -->
                    <div class="relative group">
                        <div class="absolute inset-0 bg-gradient-to-br from-orange-500/10 to-red-500/10 rounded-xl blur-lg group-hover:blur-xl transition-all duration-500"></div>
                        <div class="relative glass-card p-4 rounded-xl border border-orange-400/20 hover:border-orange-400/40 transition-all duration-300 transform hover:scale-105 hover:shadow-xl">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-orange-500/30 to-red-500/30 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-hourglass-start text-sm text-orange-300"></i>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-orange-200/60 font-medium">진행중</div>
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-orange-400 to-red-400 mb-1" id="pendingAllCount">0</div>
                                <div class="text-xs text-orange-200/80 font-medium">할 일</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-orange-400/20">
                                <div class="flex items-center justify-center gap-1 text-xs text-orange-200/60">
                                    <i class="fas fa-play-circle text-xs"></i>
                                    <span>진행 중</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 완료된 할 일 -->
                    <div class="relative group">
                        <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/10 to-teal-500/10 rounded-xl blur-lg group-hover:blur-xl transition-all duration-500"></div>
                        <div class="relative glass-card p-4 rounded-xl border border-emerald-400/20 hover:border-emerald-400/40 transition-all duration-300 transform hover:scale-105 hover:shadow-xl">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-emerald-500/30 to-teal-500/30 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-check-double text-sm text-emerald-300"></i>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-emerald-200/60 font-medium">완료</div>
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-teal-400 mb-1" id="completedAllCount">0</div>
                                <div class="text-xs text-emerald-200/80 font-medium">할 일</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-emerald-400/20">
                                <div class="flex items-center justify-center gap-1 text-xs text-emerald-200/60">
                                    <i class="fas fa-medal text-xs"></i>
                                    <span>성취 완료!</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 필터 섹션 -->
        <div class="glass-card p-4 mb-6">
            <div class="flex flex-wrap gap-2 justify-center">
                <button 
                    class="filter-btn px-4 py-2 rounded-full text-sm font-medium transition-all duration-300 active flex items-center gap-2"
                    data-filter="all"
                >
                    <i class="fas fa-th-large"></i>
                    전체
                </button>
                <button 
                    class="filter-btn px-4 py-2 rounded-full text-sm font-medium transition-all duration-300 flex items-center gap-2"
                    data-filter="pending"
                >
                    <i class="fas fa-hourglass-half"></i>
                    진행중
                </button>
                <button 
                    class="filter-btn px-4 py-2 rounded-full text-sm font-medium transition-all duration-300 flex items-center gap-2"
                    data-filter="completed"
                >
                    <i class="fas fa-check-double"></i>
                    완료
                </button>
            </div>
        </div>

        <!-- To-Do 리스트 섹션 -->
        <div class="glass-card p-6">
            <div class="space-y-3" id="todoList">
                <!-- 할 일 목록이 여기에 동적으로 생성됩니다 -->
            </div>
            
            <!-- 할 일이 없을 때 표시되는 빈 상태 메시지 -->
            <div id="emptyState" class="text-center py-12 hidden">
                <div class="text-blue-300/50 mb-4">
                    <i class="fas fa-clipboard-list text-6xl"></i>
                </div>
                <h3 class="text-lg font-medium text-blue-200 mb-2">할 일이 없습니다</h3>
                <p class="text-blue-300/70">새로운 할 일을 추가해보세요!</p>
            </div>
        </div>

        <!-- 액션 버튼 섹션 -->
        <div class="flex justify-center gap-4 mt-6">
            <button 
                id="clearCompletedBtn"
                class="px-6 py-3 bg-gradient-to-r from-gray-500 to-gray-600 text-white font-semibold rounded-lg hover:from-gray-600 hover:to-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 focus:ring-offset-transparent transition-all duration-300 transform hover:scale-105 hover:shadow-lg shadow-md flex items-center gap-2"
            >
                <i class="fas fa-trash-alt"></i>
                완료된 항목 삭제
            </button>
            <button 
                id="clearAllBtn"
                class="px-6 py-3 bg-gradient-to-r from-red-500 to-pink-600 text-white font-semibold rounded-lg hover:from-red-600 hover:to-pink-700 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2 focus:ring-offset-transparent transition-all duration-300 transform hover:scale-105 hover:shadow-lg shadow-md flex items-center gap-2"
            >
                <i class="fas fa-bomb"></i>
                전체 삭제
            </button>
        </div>
    </div>

    <!-- 편집 모달 (숨겨진 상태) -->
    <div id="editModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50">
        <div class="glass-card p-6 w-full max-w-md mx-4 transform transition-all duration-300 scale-95 opacity-0" id="modalContent">
            <h3 class="text-lg font-semibold text-white mb-4">할 일 수정</h3>
            <input 
                type="text" 
                id="editInput"
                class="w-full px-4 py-3 bg-white/20 backdrop-blur-sm border border-white/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent mb-4 text-white placeholder-blue-200"
            >
            <div class="flex gap-3 justify-end">
                <button 
                    id="cancelEditBtn"
                    class="px-4 py-2 text-blue-200 hover:text-white transition-colors duration-200 hover:bg-white/10 rounded-lg"
                >
                    취소
                </button>
                <button 
                    id="saveEditBtn"
                    class="px-4 py-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white rounded-lg hover:from-blue-600 hover:to-purple-700 transition-all duration-200"
                >
                    저장
                </button>
            </div>
        </div>
    </div>

    <style>
        /* 유리 효과 스타일 */
        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }

        /* 필터 버튼 스타일 */
        .filter-btn.active {
            background: linear-gradient(135deg, #3B82F6, #8B5CF6);
            color: white;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
        }
        
        .filter-btn:not(.active) {
            background: rgba(255, 255, 255, 0.1);
            color: #BFDBFE;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .filter-btn:hover:not(.active) {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.1);
        }

        /* 완료된 할 일 스타일 */
        .todo-item.completed {
            opacity: 0.7;
            background: rgba(16, 185, 129, 0.1);
            border-color: rgba(16, 185, 129, 0.3);
        }
        
        .todo-item.completed span {
            text-decoration: line-through;
            color: #9CA3AF;
        }

        /* 애니메이션 */
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        /* 스크롤바 스타일 */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        /* 입력 필드 포커스 효과 */
        input:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
        }

        /* 호버 효과 개선 */
        .glass-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px 0 rgba(31, 38, 135, 0.45);
        }
        
        /* 캘린더 포커스 스타일 */
        #calendarGrid [data-date-index]:focus {
            outline: none;
            transform: scale(1.05);
            z-index: 10;
        }
        
        #calendarGrid [data-date-index].ring-4 {
            box-shadow: 0 0 0 4px rgba(252, 211, 77, 0.5);
        }
        
        /* 키보드 네비게이션 안내 */
        .keyboard-hint {
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.6);
            white-space: nowrap;
        }
    </style>
</body>
</html>
