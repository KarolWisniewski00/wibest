import './bootstrap';
import { leaveRangePicker, rcpDayPicker } from './leave-range-picker';
window.wibestLeaveRange = leaveRangePicker;
window.wibestRcpDay = rcpDayPicker;
import { installLeaveCalendar } from './leave-calendar';
window.wibestLeaveCalendar = installLeaveCalendar;
import { createReportPager } from './report-pager';
window.wibestReportPager = createReportPager;
import { installSearchMemory } from './search-memory';
installSearchMemory();
import { objectMaps } from './object-maps';
import { objectList } from './object-list';
import { objectPreview } from './object-preview';

window.wibestObjectMaps = objectMaps;
window.wibestObjectList = objectList;
window.wibestObjectPreview = objectPreview;
