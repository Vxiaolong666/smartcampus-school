<template>
  <div>
    <CampusCrud
      ref="crudRef"
      :columns="columns"
      :search-fields="searchFields"
      :form-fields="formFields"
      :fetch-list="listAcademicAccounts"
      :update-api="updateAcademicAccount"
      :delete-api="(row: any) => deleteAcademicAccount(row.id)"
      edit-dialog-title="编辑教务账号"
      dialog-width="560px"
    >
      <template #toolbar-extra>
        <el-button
          type="primary"
          class="ele-btn-icon"
          :icon="PlusOutlined"
          @click="openBind"
        >
          手动绑定
        </el-button>
      </template>
    </CampusCrud>

    <!-- 手动绑定弹窗：复刻 academic_accounts.php 的搜索用户并选择、校验后提交逻辑 -->
    <ele-modal
      v-model="bindVisible"
      title="手动绑定教务账号"
      width="560px"
      append-to-body
      destroy-on-close
      :responsive="true"
      :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
    >
      <el-form
        :model="bindForm"
        :label-position="mobile ? 'top' : 'right'"
        :label-width="mobile ? void 0 : '100px'"
        @submit.prevent=""
      >
        <el-form-item label="绑定用户" required>
          <div class="user-search">
            <el-input
              v-model="keyword"
              clearable
              placeholder="输入用户ID/用户名/邮箱/QQ"
              @keyup.enter="handleSearchUsers"
            />
            <el-button
              type="primary"
              :loading="searching"
              @click="handleSearchUsers"
            >
              搜索
            </el-button>
          </div>
          <div v-if="searchResults.length" class="user-results">
            <el-button
              v-for="user in searchResults"
              :key="user.id"
              class="user-result-item"
              @click="selectUser(user)"
            >
              <strong>#{{ user.id }} {{ user.username }}</strong>
              <span v-if="user.email" class="user-result-meta">{{
                user.email
              }}</span>
              <span v-if="user.qq" class="user-result-meta"
                >QQ:{{ user.qq }}</span
              >
            </el-button>
          </div>
          <div v-if="selectedUser" class="selected-user">
            已选择：# {{ selectedUser.id }} {{ selectedUser.username
            }}<template v-if="selectedUser.email">
              （{{ selectedUser.email }}）</template
            >
          </div>
        </el-form-item>
        <el-form-item label="学工号" required>
          <el-input
            v-model="bindForm.student_id"
            clearable
            placeholder="请输入教务系统学工号"
          />
        </el-form-item>
        <el-form-item label="教务密码" required>
          <el-input
            v-model="bindForm.password"
            type="password"
            show-password
            clearable
            placeholder="请输入教务系统密码"
          />
        </el-form-item>
        <el-form-item label="真实姓名">
          <el-input
            v-model="bindForm.real_name"
            clearable
            placeholder="可选，留空自动获取"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="bindVisible = false">取消</el-button>
        <el-button type="primary" :loading="binding" @click="submitBind">
          绑定（正在验证教务账号）
        </el-button>
      </template>
    </ele-modal>
  </div>
</template>

<script lang="ts" setup>
  import { reactive, ref } from 'vue';
  import { useMobile } from '@/utils/use-mobile';

  const { mobile } = useMobile();
  import { EleMessage } from 'ele-admin-plus';
  import { PlusOutlined } from '@/components/icons';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    addAcademicAccount,
    deleteAcademicAccount,
    listAcademicAccounts,
    searchUsers,
    updateAcademicAccount,
    type SearchedUser
  } from '@/api/campus/admin-core';

  const crudRef = ref<any>(null);

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'username', label: '用户名', minWidth: 120 },
    { prop: 'email', label: '邮箱', minWidth: 170 },
    { prop: 'user_qq', label: 'QQ', width: 120 },
    { prop: 'student_id', label: '学工号', minWidth: 130 },
    { prop: 'password', label: '教务密码', width: 150, type: 'password' },
    { prop: 'real_name', label: '真实姓名', minWidth: 120 },
    { prop: 'bind_time', label: '绑定时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'student_id', placeholder: '学工号' },
    { name: 'username', placeholder: '用户名' }
  ];

  /** 编辑字段与旧编辑弹窗一致：id/student_id/password/real_name */
  const formFields: CampusField[] = [
    {
      name: 'student_id',
      label: '学工号',
      required: true,
      placeholder: '请输入学工号'
    },
    {
      name: 'password',
      label: '教务密码',
      type: 'password',
      required: true,
      placeholder: '请输入教务密码'
    },
    { name: 'real_name', label: '真实姓名', placeholder: '请输入真实姓名' }
  ];

  /* 手动绑定：搜索用户 -> 选择 -> 提交（逻辑复刻 academic_accounts.php） */
  const bindVisible = ref(false);
  const searching = ref(false);
  const binding = ref(false);
  const keyword = ref('');
  const searchResults = ref<SearchedUser[]>([]);
  const selectedUser = ref<SearchedUser | null>(null);
  const bindForm = reactive({
    user_id: '',
    student_id: '',
    password: '',
    real_name: ''
  });

  function openBind() {
    keyword.value = '';
    searchResults.value = [];
    selectedUser.value = null;
    bindForm.user_id = '';
    bindForm.student_id = '';
    bindForm.password = '';
    bindForm.real_name = '';
    bindVisible.value = true;
  }

  async function handleSearchUsers() {
    const kw = keyword.value.trim();
    if (!kw) {
      EleMessage.error({
        message: '请输入用户ID/用户名/邮箱/QQ',
        plain: true
      });
      return;
    }
    searching.value = true;
    try {
      searchResults.value = (await searchUsers(kw)) ?? [];
      if (!searchResults.value.length) {
        EleMessage.warning({ message: '未找到匹配的用户', plain: true });
      }
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      searching.value = false;
    }
  }

  function selectUser(user: SearchedUser) {
    bindForm.user_id = String(user.id);
    selectedUser.value = user;
    searchResults.value = [];
    keyword.value = '';
  }

  async function submitBind() {
    if (!bindForm.user_id) {
      EleMessage.error({
        message: '请先搜索并选择要绑定的用户',
        plain: true
      });
      return;
    }
    if (!bindForm.student_id.trim() || !bindForm.password) {
      EleMessage.error({ message: '学工号和密码不能为空', plain: true });
      return;
    }
    binding.value = true;
    try {
      await addAcademicAccount({ ...bindForm });
      EleMessage.success({ message: '教务账号绑定成功', plain: true });
      bindVisible.value = false;
      crudRef.value?.reload?.();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      binding.value = false;
    }
  }
</script>

<style lang="scss" scoped>
  .user-search {
    display: flex;
    gap: 8px;
    width: 100%;
  }

  .user-results {
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 100%;
    max-height: 200px;
    margin-top: 8px;
    overflow-y: auto;
  }

  .user-result-item {
    justify-content: flex-start;
    height: auto;
    padding: 8px 12px;
    white-space: normal;
  }

  .user-result-meta {
    margin-left: 8px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .selected-user {
    margin-top: 6px;
    font-size: 13px;
    color: var(--el-color-success);
  }
</style>
