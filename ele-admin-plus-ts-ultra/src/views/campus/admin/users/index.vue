<template>
  <div>
    <CampusCrud
      ref="crudRef"
      :columns="columns"
      :search-fields="searchFields"
      :form-fields="formFields"
      :fetch-list="listUsers"
      :update-api="updateUser"
      :delete-api="(row: any) => deleteUser(row.id)"
      add-title="新增"
      edit-dialog-title="编辑用户"
      dialog-width="620px"
    >
      <template #toolbar-extra>
        <el-button
          type="primary"
          class="ele-btn-icon"
          :icon="PlusOutlined"
          @click="openAdd"
        >
          新增用户
        </el-button>
      </template>
      <template #row-extra="{ row, reload }">
        <el-button
          v-if="Number(row.is_banned) === 0"
          link
          type="danger"
          size="small"
          @click="handleBan(row, reload)"
        >
          封禁
        </el-button>
        <el-button
          v-else
          link
          type="success"
          size="small"
          @click="handleUnban(row, reload)"
        >
          解封
        </el-button>
      </template>
    </CampusCrud>

    <!-- 新增用户弹窗：复刻旧 uset_add.php 的前端校验与字段（Ajax setUser&type=add） -->
    <ele-modal
      v-model="addVisible"
      title="新增用户"
      width="620px"
      append-to-body
      destroy-on-close
      :responsive="true"
      :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
    >
      <el-form
        :model="addForm"
        :label-position="mobile ? 'top' : 'right'"
        :label-width="mobile ? void 0 : '110px'"
      >
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="用户名" required>
              <el-input
                v-model="addForm.username"
                clearable
                placeholder="4-20位字母、数字、下划线"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="QQ号">
              <el-input
                v-model="addForm.qq"
                clearable
                placeholder="请输入QQ号"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="密码" required>
              <el-input
                v-model="addForm.password"
                type="password"
                show-password
                clearable
                placeholder="至少6位"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="确认密码" required>
              <el-input
                v-model="addForm.repassword"
                type="password"
                show-password
                clearable
                placeholder="再次输入密码"
              />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="邮箱" required>
              <el-input
                v-model="addForm.email"
                clearable
                placeholder="请输入邮箱"
              />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="积分">
              <el-input-number
                v-model="addForm.points"
                controls-position="right"
                style="width: 100%"
              />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="等级">
              <el-input-number
                v-model="addForm.level"
                controls-position="right"
                style="width: 100%"
              />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="账号状态">
              <el-select v-model="addForm.is_banned" style="width: 100%">
                <el-option label="正常" value="0" />
                <el-option label="已封禁" value="1" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="邮箱验证">
              <el-select v-model="addForm.email_verified" style="width: 100%">
                <el-option label="未验证" value="0" />
                <el-option label="已验证" value="1" />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button @click="addVisible = false">取消</el-button>
        <el-button type="primary" :loading="adding" @click="submitAdd">
          添加用户
        </el-button>
      </template>
    </ele-modal>
  </div>
</template>

<script lang="ts" setup>
  import { reactive, ref } from 'vue';
  import { useMobile } from '@/utils/use-mobile';

  const { mobile } = useMobile();
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import { PlusOutlined } from '@/components/icons';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    addUser,
    banUser,
    deleteUser,
    listUsers,
    unbanUser,
    updateUser
  } from '@/api/campus/admin-core';

  const crudRef = ref<any>(null);

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'username', label: '用户名', minWidth: 120 },
    { prop: 'email', label: '邮箱', minWidth: 180 },
    { prop: 'qq', label: 'QQ', width: 120 },
    { prop: 'points', label: '积分', width: 80, align: 'center' },
    { prop: 'level', label: '等级', width: 80, align: 'center' },
    {
      prop: 'is_banned',
      label: '状态',
      width: 100,
      align: 'center',
      formatter: (row) =>
        Number(row.is_cancelling) === 1
          ? '注销中'
          : Number(row.is_banned) === 1
            ? '已封禁'
            : '正常'
    },
    { prop: 'register_time', label: '注册时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'username', placeholder: '用户名' },
    { name: 'email', placeholder: '邮箱' },
    { name: 'qq', placeholder: 'QQ' }
  ];

  /** 编辑字段与旧 uset.php 一致：qq/points/level/is_banned/email_verified（username、email 只读不提交） */
  const formFields: CampusField[] = [
    { name: 'qq', label: 'QQ号', placeholder: '请输入QQ号' },
    { name: 'points', label: '积分', type: 'number' },
    { name: 'level', label: '等级', type: 'number' },
    {
      name: 'is_banned',
      label: '账号状态',
      type: 'select',
      defaultValue: '0',
      options: [
        { label: '正常', value: '0' },
        { label: '已封禁', value: '1' }
      ]
    },
    {
      name: 'email_verified',
      label: '邮箱验证状态',
      type: 'select',
      defaultValue: '0',
      options: [
        { label: '未验证', value: '0' },
        { label: '已验证', value: '1' }
      ]
    }
  ];

  async function handleBan(row: any, reload: () => void) {
    try {
      await ElMessageBox.confirm('确定要封禁该用户吗？', '提示', {
        type: 'warning'
      });
    } catch {
      return;
    }
    try {
      await banUser(row.id);
      EleMessage.success({ message: '封禁成功', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  async function handleUnban(row: any, reload: () => void) {
    try {
      await ElMessageBox.confirm('确定要解封该用户吗？', '提示', {
        type: 'warning'
      });
    } catch {
      return;
    }
    try {
      await unbanUser(row.id);
      EleMessage.success({ message: '解封成功', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  /* 新增用户（字段与前端校验复刻 uset_add.php） */
  const addVisible = ref(false);
  const adding = ref(false);
  const addForm = reactive({
    username: '',
    password: '',
    repassword: '',
    email: '',
    qq: '',
    points: 0,
    level: 1,
    is_banned: '0',
    email_verified: '0'
  });

  function openAdd() {
    addForm.username = '';
    addForm.password = '';
    addForm.repassword = '';
    addForm.email = '';
    addForm.qq = '';
    addForm.points = 0;
    addForm.level = 1;
    addForm.is_banned = '0';
    addForm.email_verified = '0';
    addVisible.value = true;
  }

  async function submitAdd() {
    if (addForm.username.length < 4 || addForm.username.length > 20) {
      EleMessage.error({ message: '用户名长度必须在4-20位之间', plain: true });
      return;
    }
    if (!/^[a-zA-Z0-9_]+$/.test(addForm.username)) {
      EleMessage.error({
        message: '用户名只能包含字母、数字、下划线',
        plain: true
      });
      return;
    }
    if (addForm.password.length < 6) {
      EleMessage.error({ message: '密码长度不能少于6位', plain: true });
      return;
    }
    if (addForm.password !== addForm.repassword) {
      EleMessage.error({ message: '两次输入的密码不一致', plain: true });
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(addForm.email)) {
      EleMessage.error({ message: '邮箱格式不正确', plain: true });
      return;
    }
    adding.value = true;
    try {
      await addUser({ ...addForm });
      EleMessage.success({ message: '添加用户成功', plain: true });
      addVisible.value = false;
      crudRef.value?.reload?.();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      adding.value = false;
    }
  }
</script>
