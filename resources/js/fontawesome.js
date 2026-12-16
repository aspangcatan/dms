import { library } from '@fortawesome/fontawesome-svg-core';
import { faBell, faBookmark, faCalendar, faChartBar, faClipboard, faClock, faFileLines, faFolderOpen, faHouse, faShareFromSquare, faUser } from '@fortawesome/free-regular-svg-icons';
import {
    faBars,
    faCheck,
    faChevronDown,
    faFolder,
    faMagnifyingGlass,
    faPaperPlane,
    faPaperclip,
    faPlus,
    faRightFromBracket,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';

// Outlined icons are used as ['far', 'bell'], solid ones by name.
library.add(faBell, faBookmark, faCalendar, faChartBar, faClipboard, faClock, faFileLines, faFolderOpen, faHouse, faShareFromSquare, faUser);
library.add(faBars, faCheck, faChevronDown, faFolder, faMagnifyingGlass, faPaperPlane, faPaperclip, faPlus, faRightFromBracket, faXmark);
