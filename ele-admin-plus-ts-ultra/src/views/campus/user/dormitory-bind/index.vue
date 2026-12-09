<template>
  <FeatureGate feature-key="dormitory_bind">
    <ele-page>
      <ele-card v-loading="loading">
        <div class="toolbar">
          <el-button
            type="primary"
            class="ele-btn-icon"
            :icon="PlusOutlined"
            @click="openAdd"
          >
            绑定宿舍
          </el-button>
          <el-button @click="load">刷新</el-button>
        </div>

        <el-empty v-if="!list.length && !loading" description="尚未绑定宿舍" />
        <el-table v-else :data="list" border stripe>
          <el-table-column prop="school_area" label="校区" min-width="140">
            <template #default="{ row }">{{ row.school_area || '-' }}</template>
          </el-table-column>
          <el-table-column prop="building" label="楼栋" width="140">
            <template #default="{ row }">{{ row.building || '-' }}</template>
          </el-table-column>
          <el-table-column prop="room" label="房间" width="120">
            <template #default="{ row }">{{
              row.room || row.room_num || '-'
            }}</template>
          </el-table-column>
          <el-table-column label="别名" min-width="140">
            <template #default="{ row }">{{ row.alias || '-' }}</template>
          </el-table-column>
          <el-table-column label="默认" width="90" align="center">
            <template #default="{ row }">
              <el-tag
                v-if="Number(row.is_default) === 1"
                type="success"
                size="small"
              >
                默认
              </el-tag>
              <span v-else>-</span>
            </template>
          </el-table-column>
          <el-table-column prop="bind_time" label="绑定时间" width="170">
            <template #default="{ row }">{{ row.bind_time || '-' }}</template>
          </el-table-column>
          <el-table-column label="操作" width="220" fixed="right">
            <template #default="{ row }">
              <el-button
                v-if="Number(row.is_default) !== 1"
                link
                type="primary"
                :loading="rowActionId === row.id"
                @click="handleSetDefault(row)"
              >
                设为默认
              </el-button>
              <el-button
                link
                type="primary"
                :loading="rowActionId === row.id"
                @click="handleEditAlias(row)"
              >
                改别名
              </el-button>
              <el-button
                link
                type="danger"
                :loading="rowActionId === row.id"
                @click="handleUnbind(row)"
              >
                解绑
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </ele-card>

      <!-- 新增绑定弹窗：校区 → 楼栋 → 房间三级联动 -->
      <ele-modal
        v-model="dialogVisible"
        title="绑定宿舍"
        width="560px"
        append-to-body
        :responsive="true"
        :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
      >
        <el-form
          :label-position="mobile ? 'top' : 'right'"
          :label-width="mobile ? void 0 : '80px'"
          @submit.prevent=""
        >
          <el-form-item label="校区">
            <el-select
              v-model="selectedArea"
              clearable
              filterable
              placeholder="请选择校区"
              style="width: 100%"
              @change="handleAreaChange"
            >
              <el-option
                v-for="area in areas"
                :key="String(area)"
                :label="String(area)"
                :value="String(area)"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="楼栋">
            <el-select
              v-model="selectedBuildingNo"
              clearable
              filterable
              placeholder="请先选择校区"
              style="width: 100%"
              :disabled="!selectedArea"
              @change="handleBuildingChange"
            >
              <el-option
                v-for="b in buildings"
                :key="String(b.building_no)"
                :label="b.building || String(b.building_no)"
                :value="String(b.building_no)"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="房间">
            <el-select
              v-model="selectedRoomNum"
              clearable
              filterable
              placeholder="请先选择楼栋"
              style="width: 100%"
              :disabled="!selectedBuildingNo"
            >
              <el-option
                v-for="r in rooms"
                :key="String(r.room_num)"
                :label="r.room || String(r.room_num)"
                :value="String(r.room_num)"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="别名">
            <el-input
              v-model="alias"
              clearable
              placeholder="可选，如：我的宿舍"
            />
          </el-form-item>
        </el-form>
        <template #footer>
          <el-button @click="dialogVisible = false">取消</el-button>
          <el-button
            type="primary"
            :loading="binding"
            :disabled="!selectedRoomNum"
            @click="handleBind"
          >
            确定绑定
          </el-button>
        </template>
      </ele-modal>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, onMounted } from 'vue';
  import { useMobile } from '@/utils/use-mobile';

  const { mobile } = useMobile();
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import { PlusOutlined } from '@/components/icons';
  import {
    getDormitoryList,
    getDormAreas,
    getDormBuildings,
    getDormRooms,
    bindDormitory,
    unbindDormitory,
    setDefaultDormitory,
    updateDormitoryAlias
  } from '@/api/campus/user-center';

  const loading = ref(false);
  const list = ref<any[]>([]);
  const rowActionId = ref<any>(null);

  const dialogVisible = ref(false);
  const binding = ref(false);
  const areas = ref<string[]>([]);
  const buildings = ref<any[]>([]);
  const rooms = ref<any[]>([]);
  const selectedArea = ref('');
  const selectedBuildingNo = ref('');
  const selectedRoomNum = ref('');
  const alias = ref('');

  async function load() {
    loading.value = true;
    try {
      list.value = await getDormitoryList();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function openAdd() {
    selectedArea.value = '';
    selectedBuildingNo.value = '';
    selectedRoomNum.value = '';
    alias.value = '';
    buildings.value = [];
    rooms.value = [];
    dialogVisible.value = true;
    try {
      areas.value = await getDormAreas();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  async function handleAreaChange(area: string) {
    selectedBuildingNo.value = '';
    selectedRoomNum.value = '';
    rooms.value = [];
    buildings.value = [];
    if (!area) return;
    try {
      buildings.value = await getDormBuildings(area);
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  async function handleBuildingChange(buildingNo: string) {
    selectedRoomNum.value = '';
    rooms.value = [];
    if (!buildingNo) return;
    try {
      rooms.value = await getDormRooms(selectedArea.value, buildingNo);
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  async function handleBind() {
    if (!selectedRoomNum.value) return;
    binding.value = true;
    try {
      await bindDormitory({
        room_num: selectedRoomNum.value,
        alias: alias.value
      });
      EleMessage.success({ message: '绑定成功', plain: true });
      dialogVisible.value = false;
      load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      binding.value = false;
    }
  }

  async function handleSetDefault(row: any) {
    rowActionId.value = row.id;
    try {
      await setDefaultDormitory(row.id);
      EleMessage.success({ message: '设置成功', plain: true });
      load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      rowActionId.value = null;
    }
  }

  async function handleEditAlias(row: any) {
    let value: string;
    try {
      const res = await ElMessageBox.prompt('请输入宿舍别名', '修改别名', {
        inputValue: row.alias ?? '',
        confirmButtonText: '确定',
        cancelButtonText: '取消'
      });
      value = res.value ?? '';
    } catch {
      return;
    }
    rowActionId.value = row.id;
    try {
      await updateDormitoryAlias(row.id, value);
      EleMessage.success({ message: '更新成功', plain: true });
      load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      rowActionId.value = null;
    }
  }

  async function handleUnbind(row: any) {
    try {
      await ElMessageBox.confirm(
        '确定要解绑该宿舍吗？解绑后将无法查询该宿舍电费。',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    rowActionId.value = row.id;
    try {
      await unbindDormitory(row.id);
      EleMessage.success({ message: '解绑成功', plain: true });
      load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      rowActionId.value = null;
    }
  }

  onMounted(load);
</script>

<style lang="scss" scoped>
  .toolbar {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
  }
</style>
